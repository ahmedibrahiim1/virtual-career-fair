<?php
require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/models/UserModel.php';
require_once ROOT_PATH . '/models/BoothModel.php';
require_once ROOT_PATH . '/models/QueueModel.php';
require_once ROOT_PATH . '/models/ChatModel.php';
require_once ROOT_PATH . '/models/StudentModel.php';
require_once ROOT_PATH . '/models/ResumeModel.php';
require_once ROOT_PATH . '/models/NotificationModel.php';
require_once ROOT_PATH . '/models/FairEventModel.php';
require_once ROOT_PATH . '/patterns/EventObserver.php';

class StudentController extends Controller
{

    private UserModel  $userModel;
    private BoothModel $boothModel;
    private QueueModel $queueModel;
    private ChatModel  $chatModel;

    public function __construct()
    {
        $this->userModel  = new UserModel();
        $this->boothModel = new BoothModel();
        $this->queueModel = new QueueModel();
        $this->chatModel  = new ChatModel();
    }

    // GET /student/dashboard
    public function dashboard(): void
    {
        $session = $this->requireAuth('student');
        $db = Database::getInstance()->getConnection();

        $student = $db->prepare("SELECT * FROM students WHERE user_id=:uid");
        $student->execute([':uid' => $session['user_id']]);
        $studentData = $student->fetch();

        $myQueues = $studentData
            ? $this->queueModel->getStudentQueues($studentData['id'])
            : [];

        $upcomingEvents = $db->query("
            SELECT *,
                CASE
                    WHEN NOW() > end_datetime   THEN 'completed'
                    WHEN NOW() >= start_datetime AND NOW() <= end_datetime THEN 'live'
                    ELSE 'upcoming'
                END AS computed_status
            FROM fair_events 
            WHERE is_deleted = 0 
            ORDER BY start_datetime ASC LIMIT 5
        ")->fetchAll();

        $notifications = $db->prepare("
            SELECT * FROM notifications WHERE user_id=:uid AND is_read=0 ORDER BY sent_at DESC LIMIT 10
        ");
        $notifications->execute([':uid' => $session['user_id']]);
        $notifs = $notifications->fetchAll();

        // Check for active chat session
        $activeSessionStmt = $db->prepare("
            SELECT cs.id, c.name AS company_name
            FROM chat_sessions cs
            JOIN booths b ON cs.booth_id = b.id
            JOIN companies c ON b.company_id = c.id
            JOIN students s ON cs.student_id = s.id
            WHERE s.user_id = :uid AND cs.status IN ('active','extended')
            LIMIT 1
        ");
        $activeSessionStmt->execute([':uid' => $session['user_id']]);
        $activeSession = $activeSessionStmt->fetch();

        $this->view('student.dashboard', compact('studentData', 'myQueues', 'upcomingEvents', 'notifs', 'activeSession'));
    }

    // GET /student/profile
    public function profile(): void
    {
        $session = $this->requireAuth('student');
        $user = $this->userModel->getWithProfile($session['user_id']);
        $db = Database::getInstance()->getConnection();
        $resumes = $db->prepare("SELECT * FROM resumes WHERE student_id=:sid ORDER BY created_at DESC");
        $resumes->execute([':sid' => $user['student_profile_id']]);
        $resumeList = $resumes->fetchAll();
        $this->view('student.profile', ['user' => $user, 'resumes' => $resumeList, 'flash' => $this->getFlash()]);
    }

    // POST /student/profile/update
    public function updateProfile(): void
    {
        $session = $this->requireAuth('student');
        $this->userModel->update($session['user_id'], ['full_name' => $this->input('full_name')]);
        $db = Database::getInstance()->getConnection();
        $db->prepare("
            UPDATE students SET major=:major, gpa=:gpa, graduation_year=:year, career_interests=:interests
            WHERE user_id=:uid
        ")->execute([
            ':major'     => $this->input('major'),
            ':gpa'       => $this->input('gpa'),
            ':year'      => $this->input('graduation_year'),
            ':interests' => $this->input('career_interests'),
            ':uid'       => $session['user_id'],
        ]);
        $this->flash('success', 'Profile updated!');
        $this->redirect('/student/profile');
    }

    // POST /student/resume/upload
    public function uploadResume(): void
    {
        $session = $this->requireAuth('student');
        $db = Database::getInstance()->getConnection();
        $student = $db->prepare("SELECT id FROM students WHERE user_id=:uid");
        $student->execute([':uid' => $session['user_id']]);
        $studentData = $student->fetch();

        if (!isset($_FILES['resume']) || $_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
            $this->flash('error', 'Upload failed.');
            $this->redirect('/student/profile');
            return;
        }
        if ($_FILES['resume']['size'] > MAX_RESUME_SIZE) {
            $this->flash('error', 'File too large. Max 5MB.');
            $this->redirect('/student/profile');
            return;
        }
        if (!in_array(mime_content_type($_FILES['resume']['tmp_name']), ALLOWED_RESUME_TYPES)) {
            $this->flash('error', 'Only PDF files allowed.');
            $this->redirect('/student/profile');
            return;
        }

        $fileName = uniqid() . '_' . basename($_FILES['resume']['name']);
        $dest = UPLOAD_PATH . '/resumes/' . $fileName;
        if (!is_dir(UPLOAD_PATH . '/resumes')) mkdir(UPLOAD_PATH . '/resumes', 0755, true);

        if (move_uploaded_file($_FILES['resume']['tmp_name'], $dest)) {
            $db->prepare("UPDATE resumes SET is_active=0 WHERE student_id=:sid")->execute([':sid' => $studentData['id']]);
            $db->prepare("INSERT INTO resumes (student_id, version_name, file_path, is_active) VALUES (:sid,:name,:path,1)")
                ->execute([':sid' => $studentData['id'], ':name' => $this->input('version_name', 'My Resume'), ':path' => 'uploads/resumes/' . $fileName]);
            $this->flash('success', 'Resume uploaded!');
        } else {
            $this->flash('error', 'Upload failed.');
        }
        $this->redirect('/student/profile');
    }

    // POST /student/resume/{resumeId}/activate
    public function setActiveResume(int $resumeId): void
    {
        $session = $this->requireAuth('student');
        $db = Database::getInstance()->getConnection();
        $studentRow = $db->prepare("SELECT id FROM students WHERE user_id=:uid");
        $studentRow->execute([':uid' => $session['user_id']]);
        $student = $studentRow->fetch();
        if (!$student) {
            $this->flash('error', 'Profile not found.');
            $this->redirect('/student/profile');
            return;
        }
        // Verify resume belongs to this student
        $check = $db->prepare("SELECT id FROM resumes WHERE id=:rid AND student_id=:sid");
        $check->execute([':rid' => $resumeId, ':sid' => $student['id']]);
        if (!$check->fetch()) {
            $this->flash('error', 'Resume not found.');
            $this->redirect('/student/profile');
            return;
        }
        $db->prepare("UPDATE resumes SET is_active=0 WHERE student_id=:sid")->execute([':sid' => $student['id']]);
        $db->prepare("UPDATE resumes SET is_active=1 WHERE id=:rid")->execute([':rid' => $resumeId]);
        $this->flash('success', 'Active resume updated!');
        $this->redirect('/student/profile');
    }

    // POST /student/resume/{resumeId}/delete
    public function deleteResume(int $resumeId): void
    {
        $session = $this->requireAuth('student');
        $db = Database::getInstance()->getConnection();
        $studentRow = $db->prepare("SELECT id FROM students WHERE user_id=:uid");
        $studentRow->execute([':uid' => $session['user_id']]);
        $student = $studentRow->fetch();

        $resume = $db->prepare("SELECT * FROM resumes WHERE id=:rid AND student_id=:sid");
        $resume->execute([':rid' => $resumeId, ':sid' => $student['id'] ?? 0]);
        $r = $resume->fetch();

        if (!$r) {
            $this->flash('error', 'Resume not found.');
            $this->redirect('/student/profile');
            return;
        }

        // Delete file from disk
        $filePath = ROOT_PATH . '/public/' . $r['file_path'];
        if (file_exists($filePath)) @unlink($filePath);

        $db->prepare("DELETE FROM resumes WHERE id=:rid")->execute([':rid' => $resumeId]);
        $this->flash('success', 'Resume deleted.');
        $this->redirect('/student/profile');
    }

    // POST /student/resume/{resumeId}/rename
    public function renameResume(int $resumeId): void
    {
        $session = $this->requireAuth('student');
        $db = Database::getInstance()->getConnection();
        $studentRow = $db->prepare("SELECT id FROM students WHERE user_id=:uid");
        $studentRow->execute([':uid' => $session['user_id']]);
        $student = $studentRow->fetch();

        $check = $db->prepare("SELECT id FROM resumes WHERE id=:rid AND student_id=:sid");
        $check->execute([':rid' => $resumeId, ':sid' => $student['id'] ?? 0]);

        if (!$check->fetch()) {
            $this->flash('error', 'Resume not found.');
            $this->redirect('/student/profile');
            return;
        }

        $newName = trim($this->input('version_name'));
        if (!$newName) {
            $this->flash('error', 'Name cannot be empty.');
            $this->redirect('/student/profile');
            return;
        }

        $db->prepare("UPDATE resumes SET version_name=:name WHERE id=:rid")
            ->execute([':name' => $newName, ':rid' => $resumeId]);
        $this->flash('success', 'Resume renamed successfully!');
        $this->redirect('/student/profile');
    }

    // GET /student/fairs
    public function fairs(): void
    {
        $this->requireAuth('student');
        $db = Database::getInstance()->getConnection();
        $events = $db->query("
            SELECT *,
                CASE
                    WHEN NOW() > end_datetime   THEN 'completed'
                    WHEN NOW() >= start_datetime AND NOW() <= end_datetime THEN 'live'
                    ELSE 'upcoming'
                END AS computed_status
            FROM fair_events
            WHERE is_deleted = 0
            ORDER BY start_datetime ASC
        ")->fetchAll();
        $this->view('student.fairs', ['events' => $events]);
    }

    // GET /student/fair/{eventId}/booths
    public function booths(int $eventId): void
    {
        $this->requireAuth('student');
        $booths = $this->boothModel->getBoothsWithDetails($eventId);
        $db = Database::getInstance()->getConnection();
        $event = $db->prepare("
            SELECT *,
                CASE
                    WHEN NOW() > end_datetime   THEN 'completed'
                    WHEN NOW() >= start_datetime AND NOW() <= end_datetime THEN 'live'
                    ELSE 'upcoming'
                END AS computed_status
            FROM fair_events WHERE id=:id AND is_deleted = 0
        ");
        $event->execute([':id' => $eventId]);
        $eventData = $event->fetch();
        if (!$eventData) {
            $this->flash('error', 'Event not found or has been deleted.');
            $this->redirect('/student/fairs');
            return;
        }
        $this->view('student.booths', ['booths' => $booths, 'event' => $eventData]);
    }

    // GET /student/booth/{boothId}
    public function boothDetail(int $boothId): void
    {
        $session = $this->requireAuth('student');
        $booth = $this->boothModel->getBoothDetail($boothId);
        if (!$booth) {
            $this->flash('error', 'Booth not found.');
            $this->redirect('/student/fairs');
            return;
        }
        $handouts = $this->boothModel->getHandouts($boothId);
        $queueCount = $this->queueModel->getQueueCount($boothId);

        // Check if student is in queue
        $db = Database::getInstance()->getConnection();
        $studentRow = $db->prepare("SELECT id FROM students WHERE user_id=:uid");
        $studentRow->execute([':uid' => $session['user_id']]);
        $student = $studentRow->fetch();
        $myPosition = $student ? $this->queueModel->getStudentPosition($boothId, $student['id']) : 0;

        // Check if student has active session at this booth
        $activeSessionStmt = $db->prepare("
            SELECT cs.id FROM chat_sessions cs
            WHERE cs.booth_id = :bid AND cs.student_id = :sid
            AND cs.status IN ('active','extended') LIMIT 1
        ");
        $activeSessionStmt->execute([
            ':bid' => $boothId,
            ':sid' => $student['id'] ?? 0,
        ]);
        $activeSession = $activeSessionStmt->fetch();

        $this->view('student.booth_detail', compact('booth', 'handouts', 'queueCount', 'myPosition', 'student', 'activeSession'));
    }

    // POST /student/booth/{boothId}/join-queue
    public function joinQueue(int $boothId): void
    {
        $session = $this->requireAuth('student');
        $db = Database::getInstance()->getConnection();
        $studentRow = $db->prepare("SELECT id FROM students WHERE user_id=:uid");
        $studentRow->execute([':uid' => $session['user_id']]);
        $student = $studentRow->fetch();

        if (!$student) {
            $this->json(['success' => false, 'message' => 'Student profile not found.'], 400);
            return;
        }

        $booth = $this->boothModel->getBoothDetail($boothId);
        if (!$booth || strtotime($booth['end_datetime']) < time()) {
            $this->json(['success' => false, 'message' => 'This event has ended.'], 400);
            return;
        }

        $result = $this->queueModel->joinQueue($boothId, $student['id']);

        if ($result['success']) {
            $booth = $this->boothModel->getBoothDetail($boothId);
            EventDispatcher::getInstance()->notify('queue_joined', [
                'user_id'  => $session['user_id'],
                'company'  => $booth['company_name'],
                'position' => $result['position'],
                'entity_type' => 'queue_entries',
                'entity_id'   => $result['entry_id'],
            ]);
        }

        if ($this->isAjax()) {
            $this->json($result);
        } else {
            $this->flash($result['success'] ? 'success' : 'error', $result['message'] ?? 'Joined queue!');
            $this->redirect("/student/booth/{$boothId}");
        }
    }

    // POST /student/booth/{boothId}/leave-queue
    public function leaveQueue(int $boothId): void
    {
        $session = $this->requireAuth('student');
        $db = Database::getInstance()->getConnection();
        $studentRow = $db->prepare("SELECT id FROM students WHERE user_id=:uid");
        $studentRow->execute([':uid' => $session['user_id']]);
        $student = $studentRow->fetch();

        $ok = $student && $this->queueModel->leaveQueue($boothId, $student['id']);
        if ($this->isAjax()) {
            $this->json(['success' => $ok]);
        } else {
            $this->flash($ok ? 'success' : 'error', $ok ? 'Left queue.' : 'Error leaving queue.');
            $this->redirect("/student/booth/{$boothId}");
        }
    }

    // POST /student/session/{sessionId}/feedback
    public function submitFeedback(int $sessionId): void
    {
        $session = $this->requireAuth('student');
        $db = Database::getInstance()->getConnection();
        $studentRow = $db->prepare("SELECT id FROM students WHERE user_id=:uid");
        $studentRow->execute([':uid' => $session['user_id']]);
        $student = $studentRow->fetch();

        if (!$student) {
            $this->flash('error', 'Profile not found.');
            $this->redirect('/student/dashboard');
            return;
        }

        $rating   = (int)$this->input('rating');
        $comments = trim($this->input('comments', ''));

        // Insert or update feedback (UNIQUE on session_id)
        $stmt = $db->prepare("
            INSERT INTO student_feedback (session_id, student_id, rating, comments)
            VALUES (:sid, :stid, :rating, :comments)
            ON DUPLICATE KEY UPDATE rating=:rating2, comments=:comments2
        ");
        $stmt->execute([
            ':sid'      => $sessionId,
            ':stid'     => $student['id'],
            ':rating'   => $rating,
            ':comments' => $comments,
            ':rating2'  => $rating,
            ':comments2' => $comments,
        ]);

        $this->flash('success', 'Thank you for your feedback!');
        $this->redirect('/student/history');
    }

    // GET /student/session/check?booth={boothId}  — AJAX polling
    public function checkSession(): void
    {
        $session = $this->requireAuth('student');
        $boothId = (int)($_GET['booth'] ?? 0);
        $db = Database::getInstance()->getConnection();

        $studentRow = $db->prepare("SELECT id FROM students WHERE user_id=:uid");
        $studentRow->execute([':uid' => $session['user_id']]);
        $student = $studentRow->fetch();

        if (!$student || !$boothId) {
            $this->json(['session_id' => null]);
            return;
        }

        $stmt = $db->prepare("
            SELECT id FROM chat_sessions
            WHERE booth_id=:bid AND student_id=:sid AND status IN ('active','extended')
            LIMIT 1
        ");
        $stmt->execute([':bid' => $boothId, ':sid' => $student['id']]);
        $row = $stmt->fetch();

        $this->json(['session_id' => $row ? $row['id'] : null]);
    }

    // GET /student/session/{sessionId}
    public function session(int $sessionId): void
    {
        $session = $this->requireAuth('student');
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("
            SELECT cs.*,
                   c.name AS company_name,
                   u_r.full_name AS recruiter_name,
                   TIMESTAMPDIFF(SECOND, cs.started_at, NOW()) AS elapsed_seconds,
                   (cs.duration_minutes * 60) AS total_seconds
            FROM chat_sessions cs
            JOIN booths b ON cs.booth_id = b.id
            JOIN companies c ON b.company_id = c.id
            JOIN recruiters r ON cs.recruiter_id = r.id
            JOIN users u_r ON r.user_id = u_r.id
            WHERE cs.id = :id AND cs.status IN ('active','extended')
            LIMIT 1
        ");
        $stmt->execute([':id' => $sessionId]);
        $chatSession = $stmt->fetch();

        if (!$chatSession) {
            $this->flash('error', 'Session not found or already ended.');
            $this->redirect('/student/dashboard');
            return;
        }
        $messages = $this->chatModel->getMessages($sessionId);

        // Get active resume for "Send CV" button
        $db2 = Database::getInstance()->getConnection();
        $sRow = $db2->prepare("SELECT id FROM students WHERE user_id=:uid");
        $sRow->execute([':uid' => $session['user_id']]);
        $sData = $sRow->fetch();
        $activeResume = null;
        if ($sData) {
            $rStmt = $db2->prepare("SELECT * FROM resumes WHERE student_id=:sid AND is_active=1 LIMIT 1");
            $rStmt->execute([':sid' => $sData['id']]);
            $activeResume = $rStmt->fetch();
        }

        $this->view('student.session', compact('chatSession', 'messages', 'activeResume'));
    }

    // POST /student/session/{sessionId}/message
    public function sendMessage(int $sessionId): void
    {
        $session = $this->requireAuth('student');
        $msg = $this->input('message');
        $type = $this->input('type', 'text');
        $filePath = $this->input('file_path', null);
        if (!$msg) {
            $this->json(['success' => false], 400);
            return;
        }
        $id = $this->chatModel->sendMessage($sessionId, $session['user_id'], $msg, $type, $filePath);
        $this->json(['success' => true, 'message_id' => $id]);
    }

    // GET /student/session/{sessionId}/messages
    public function getMessages(int $sessionId): void
    {
        $this->requireAuth('student');
        $messages = $this->chatModel->getMessages($sessionId);
        $this->json(['messages' => $messages]);
    }

    // GET /student/history
    public function history(): void
    {
        $session = $this->requireAuth('student');
        $db = Database::getInstance()->getConnection();

        // Get sessions with feedback status
        $stmt = $db->prepare("
            SELECT cs.*, c.name AS company_name, u_s.full_name AS student_name,
                   sf.id AS feedback_id, sf.rating AS my_rating
            FROM chat_sessions cs
            JOIN students s ON cs.student_id = s.id
            JOIN users u_s ON s.user_id = u_s.id
            JOIN recruiters r ON cs.recruiter_id = r.id
            JOIN companies c ON r.company_id = c.id
            LEFT JOIN student_feedback sf ON sf.session_id = cs.id AND sf.student_id = s.id
            WHERE s.user_id = :uid
            ORDER BY cs.started_at DESC
        ");
        $stmt->execute([':uid' => $session['user_id']]);
        $sessions = $stmt->fetchAll();

        $this->view('student.history', ['sessions' => $sessions]);
    }
}
