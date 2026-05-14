<?php
require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/models/UserModel.php';
require_once ROOT_PATH . '/models/NotificationModel.php';
require_once ROOT_PATH . '/patterns/EventObserver.php';

class AlumniController extends Controller
{

    private UserModel          $userModel;
    private NotificationModel  $notifModel;

    public function __construct()
    {
        $this->userModel  = new UserModel();
        $this->notifModel = new NotificationModel();
    }

    // ─────────────────────────────────────────
    // GET /alumni/dashboard
    // ─────────────────────────────────────────
    public function dashboard(): void
    {
        $session = $this->requireAuth('alumni');
        $db      = Database::getInstance()->getConnection();

        // جيب بيانات الـ alumni
        $stmt = $db->prepare("SELECT * FROM alumni WHERE user_id = :uid");
        $stmt->execute([':uid' => $session['user_id']]);
        $alumniData = $stmt->fetch();

        // عدد الإشعارات غير المقروءة
        $unreadCount = $this->notifModel->countUnread($session['user_id']);

        // آخر 5 إشعارات
        $notifications = $this->notifModel->getForUser($session['user_id'], true);

        $this->view('alumni.dashboard', compact('alumniData', 'unreadCount', 'notifications'));
    }

    // ─────────────────────────────────────────
    // GET /alumni/profile
    // ─────────────────────────────────────────
    public function profile(): void
    {
        $session = $this->requireAuth('alumni');
        $db      = Database::getInstance()->getConnection();

        $stmt = $db->prepare("
            SELECT a.*, u.full_name, u.email
            FROM alumni a
            JOIN users u ON a.user_id = u.id
            WHERE a.user_id = :uid
        ");
        $stmt->execute([':uid' => $session['user_id']]);
        $alumniData = $stmt->fetch();

        $this->view('alumni.profile', compact('alumniData'), ['flash' => $this->getFlash()]);
    }

    // ─────────────────────────────────────────
    // POST /alumni/profile/update
    // ─────────────────────────────────────────
    public function updateProfile(): void
    {
        $session = $this->requireAuth('alumni');
        $db      = Database::getInstance()->getConnection();

        $errors = $this->validate($_POST, [
            'major'            => 'required',
            'graduation_year'  => 'required',
        ]);

        if ($errors) {
            $this->flash('error', 'Please fix the errors below.');
            $this->redirect('/alumni/profile');
            return;
        }

        $stmt = $db->prepare("
            UPDATE alumni
            SET major             = :major,
                graduation_year   = :graduation_year,
                current_company   = :current_company,
                current_job_title = :current_job_title,
                linkedin_url      = :linkedin_url
            WHERE user_id = :uid
        ");
        $stmt->execute([
            ':major'             => $this->input('major'),
            ':graduation_year'   => $this->input('graduation_year'),
            ':current_company'   => $this->input('current_company'),
            ':current_job_title' => $this->input('current_job_title'),
            ':linkedin_url'      => $this->input('linkedin_url'),
            ':uid'               => $session['user_id'],
        ]);

        // Update full_name in users too
        $this->userModel->update($session['user_id'], [
            'full_name' => $this->input('full_name'),
        ]);

        EventDispatcher::getInstance()->notify('profile_updated', [
            'user_id'     => $session['user_id'],
            'entity_type' => 'alumni',
            'action'      => 'PROFILE_UPDATED',
        ]);

        $this->flash('success', 'Profile updated successfully.');
        $this->redirect('/alumni/profile');
    }

    // ─────────────────────────────────────────
    // POST /alumni/mentor/toggle
    // بيفعّل أو يوقف الـ is_mentor
    // ─────────────────────────────────────────
    public function toggleMentor(): void
    {
        $session = $this->requireAuth('alumni');
        $db      = Database::getInstance()->getConnection();

        // اعرف الحالة الحالية
        $stmt = $db->prepare("SELECT is_mentor FROM alumni WHERE user_id = :uid");
        $stmt->execute([':uid' => $session['user_id']]);
        $current = $stmt->fetchColumn();

        // عكّسها
        $newStatus = $current ? 0 : 1;
        $stmt = $db->prepare("UPDATE alumni SET is_mentor = :val WHERE user_id = :uid");
        $stmt->execute([':val' => $newStatus, ':uid' => $session['user_id']]);

        EventDispatcher::getInstance()->notify('mentor_toggled', [
            'user_id'     => $session['user_id'],
            'entity_type' => 'alumni',
            'action'      => $newStatus ? 'MENTOR_ENABLED' : 'MENTOR_DISABLED',
        ]);

        $message = $newStatus
            ? 'You are now available as a mentor!'
            : 'Mentor mode has been disabled.';

        if ($this->isAjax()) {
            $this->json(['success' => true, 'is_mentor' => $newStatus, 'message' => $message]);
        } else {
            $this->flash('success', $message);
            $this->redirect('/alumni/profile');
        }
    }

    // ─────────────────────────────────────────
    // GET /alumni/notifications
    // ─────────────────────────────────────────
    public function notifications(): void
    {
        $session       = $this->requireAuth('alumni');
        $notifications = $this->notifModel->getForUser($session['user_id']);
        $this->notifModel->markAllAsRead($session['user_id']);
        $this->view('alumni.notifications', compact('notifications'));
    }
}
