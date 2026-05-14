<?php
require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/models/UserModel.php';
require_once ROOT_PATH . '/models/BoothModel.php';
require_once ROOT_PATH . '/models/QueueModel.php';
require_once ROOT_PATH . '/models/ChatModel.php';
require_once ROOT_PATH . '/models/RatingModel.php';
require_once ROOT_PATH . '/models/RecruiterModel.php';
require_once ROOT_PATH . '/models/NotificationModel.php';
require_once ROOT_PATH . '/patterns/EventObserver.php';

class RecruiterController extends Controller
{

    private BoothModel $boothModel;
    private QueueModel $queueModel;
    private ChatModel  $chatModel;
    private UserModel  $userModel;

    public function __construct()
    {
        $this->boothModel = new BoothModel();
        $this->queueModel = new QueueModel();
        $this->chatModel  = new ChatModel();
        $this->userModel  = new UserModel();
    }

    // GET /recruiter/dashboard
    public function dashboard(): void
    {
        $session = $this->requireAuth('recruiter');
        $db = Database::getInstance()->getConnection();

        $recruiter = $db->prepare("SELECT r.*, c.name AS company_name FROM recruiters r JOIN companies c ON r.company_id = c.id WHERE r.user_id=:uid");
        $recruiter->execute([':uid' => $session['user_id']]);
        $recruiterData = $recruiter->fetch();

        // Active booths for this company
        $booths = [];
        if ($recruiterData) {
            $booths = $db->prepare("
                SELECT b.*, fe.title AS fair_title, fe.end_datetime,
                       (SELECT COUNT(*) FROM queue_entries q WHERE q.booth_id=b.id AND q.status='waiting') AS queue_count
                FROM booths b
                JOIN fair_events fe ON b.fair_event_id = fe.id
                WHERE b.company_id = :cid AND fe.is_deleted = 0
                ORDER BY fe.start_datetime DESC
            ");
            $booths->execute([':cid' => $recruiterData['company_id']]);
            $booths = $booths->fetchAll();
        }

        $recentSessions = $this->chatModel->getSessionHistory($session['user_id'], 'recruiter');
        $this->view('recruiter.dashboard', compact('recruiterData', 'booths', 'recentSessions'));
    }

    // GET /recruiter/booth/{boothId}/manage
    public function manageBooth(int $boothId): void
    {
        $session = $this->requireAuth('recruiter');
        $booth = $this->boothModel->getBoothDetail($boothId);
        if (!$booth) {
            $this->flash('error', 'Booth not found.');
            $this->redirect('/recruiter/dashboard');
            return;
        }

        $queue          = $this->queueModel->getQueue($boothId);
        $activeSession  = $this->chatModel->getActiveSession($boothId);
        $recruiters     = $this->boothModel->getRecruiters($boothId);
        $this->view('recruiter.manage_booth', compact('booth', 'queue', 'activeSession', 'recruiters'));
    }

    // POST /recruiter/booth/{boothId}/queue-status
    public function updateQueueStatus(int $boothId): void
    {
        $this->requireAuth('recruiter');
        
        $booth = $this->boothModel->getBoothDetail($boothId);
        if (!$booth || strtotime($booth['end_datetime']) < time()) {
            $this->json(['success' => false, 'error' => 'Event is already completed.']);
            return;
        }

        $status = $this->input('status');
        $this->boothModel->updateQueueStatus($boothId, $status);
        $this->json(['success' => true, 'status' => $status]);
    }

    // POST /recruiter/booth/{boothId}/next
    public function callNext(int $boothId): void
    {
        $session = $this->requireAuth('recruiter');
        $db = Database::getInstance()->getConnection();

        // Get recruiter id
        $rec = $db->prepare("SELECT id FROM recruiters WHERE user_id=:uid");
        $rec->execute([':uid' => $session['user_id']]);
        $recruiter = $rec->fetch();

        $next = $this->queueModel->getNextInQueue($boothId);
        if (!$next) {
            $this->json(['success' => false, 'message' => 'Queue is empty.']);
            return;
        }

        // Start session
        $this->queueModel->startSession($next['id']);
        $sessionId = $this->chatModel->startSession($next['id'], $next['student_id'], $recruiter['id'], $boothId);

        // Get student's user_id for notification
        $studentUser = $db->prepare("SELECT u.id AS user_id FROM students s JOIN users u ON s.user_id=u.id WHERE s.id=:sid");
        $studentUser->execute([':sid' => $next['student_id']]);
        $studentUserData = $studentUser->fetch();

        $booth = $this->boothModel->getBoothDetail($boothId);
        EventDispatcher::getInstance()->notify('session_started', [
            'user_id'  => $studentUserData['user_id'],
            'company'  => $booth['company_name'],
            'entity_type' => 'chat_sessions',
            'entity_id'   => $sessionId,
        ]);

        $this->json(['success' => true, 'session_id' => $sessionId, 'student_name' => $next['full_name']]);
    }

    // POST /recruiter/session/{sessionId}/end
    public function endSession(int $sessionId): void
    {
        $this->requireAuth('recruiter');
        $chatSession = $this->chatModel->find($sessionId);
        $this->chatModel->endSession($sessionId);
        if ($chatSession) {
            $this->queueModel->completeSession($chatSession['queue_entry_id']);
        }
        $this->json(['success' => true]);
    }

    // POST /recruiter/session/{sessionId}/extend
    public function extendSession(int $sessionId): void
    {
        $this->requireAuth('recruiter');
        $this->chatModel->extendSession($sessionId);
        $this->json(['success' => true, 'extended_minutes' => EXTENSION_MINUTES]);
    }

    // POST /recruiter/session/{sessionId}/rate
    public function rateCandidate(int $sessionId): void
    {
        $session = $this->requireAuth('recruiter');
        $db = Database::getInstance()->getConnection();
        $rec = $db->prepare("SELECT id FROM recruiters WHERE user_id=:uid");
        $rec->execute([':uid' => $session['user_id']]);
        $recruiter = $rec->fetch();
        $chatSession = $this->chatModel->find($sessionId);

        $this->chatModel->rateCandidate(
            $sessionId,
            $recruiter['id'],
            $chatSession['student_id'],
            [
                'communication' => (int)$this->input('communication_score'),
                'technical'     => (int)$this->input('technical_score'),
                'culture_fit'   => (int)$this->input('culture_fit_score'),
                'overall'       => (int)$this->input('overall_score'),
            ],
            $this->input('notes', ''),
            (bool)$this->input('flag_followup', false)
        );

        $this->flash('success', 'Candidate rated successfully.');
        $this->redirect('/recruiter/dashboard');
    }

    // GET /recruiter/candidates
    public function candidates(): void
    {
        $session = $this->requireAuth('recruiter');
        $db = Database::getInstance()->getConnection();
        $rec = $db->prepare("SELECT id, company_id FROM recruiters WHERE user_id=:uid");
        $rec->execute([':uid' => $session['user_id']]);
        $recruiter = $rec->fetch();

        $candidates = $db->prepare("
            SELECT u.full_name, s.university_id, u.email, s.major, s.gpa, s.graduation_year,
                   cr.overall_score, cr.communication_score, cr.technical_score,
                   cr.culture_fit_score, cr.notes, cr.is_flagged_followup,
                   cs.started_at AS session_date, cs.id AS session_id, s.id AS student_id
            FROM candidate_ratings cr
            JOIN chat_sessions cs ON cr.session_id = cs.id
            JOIN students s ON cr.student_id = s.id
            JOIN users u ON s.user_id = u.id
            WHERE cr.recruiter_id = :rid
            ORDER BY cr.rated_at DESC
        ");
        $candidates->execute([':rid' => $recruiter['id'] ?? 0]);
        $candidateList = $candidates->fetchAll();
        $this->view('recruiter.candidates', ['candidates' => $candidateList]);
    }

    // POST /recruiter/invite/{studentId}
    public function sendInvitation(int $studentId): void
    {
        $session = $this->requireAuth('recruiter');
        $db = Database::getInstance()->getConnection();
        $rec = $db->prepare("SELECT id FROM recruiters WHERE user_id=:uid");
        $rec->execute([':uid' => $session['user_id']]);
        $recruiter = $rec->fetch();

        $db->prepare("
            INSERT INTO interview_invitations (recruiter_id, student_id, proposed_datetime, location_or_link)
            VALUES (:rid, :sid, :dt, :loc)
        ")->execute([
            ':rid' => $recruiter['id'],
            ':sid' => $studentId,
            ':dt'  => $this->input('proposed_datetime'),
            ':loc' => $this->input('location_or_link'),
        ]);

        $student = $db->prepare("SELECT u.id AS user_id FROM students s JOIN users u ON s.user_id=u.id WHERE s.id=:sid");
        $student->execute([':sid' => $studentId]);
        $studentUser = $student->fetch();
        $rec2 = $db->prepare("SELECT c.name FROM recruiters r JOIN companies c ON r.company_id=c.id WHERE r.id=:rid");
        $rec2->execute([':rid' => $recruiter['id']]);
        $companyData = $rec2->fetch();

        EventDispatcher::getInstance()->notify('interview_invite', [
            'user_id' => $studentUser['user_id'],
            'company' => $companyData['name'],
            'entity_type' => 'interview_invitations',
        ]);

        $this->json(['success' => true, 'message' => 'Invitation sent!']);
    }

    // POST /recruiter/session/{sessionId}/message
    public function sendMessage(int $sessionId): void
    {
        $session = $this->requireAuth('recruiter');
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

    // GET /recruiter/session/{sessionId}/messages
    public function getMessages(int $sessionId): void
    {
        $this->requireAuth('recruiter');
        $messages = $this->chatModel->getMessages($sessionId);
        $this->json(['messages' => $messages]);
    }
}
