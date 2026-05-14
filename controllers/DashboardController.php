<?php
require_once ROOT_PATH . '/core/Controller.php';

class DashboardController extends Controller
{
    public function index(): void
    {
        if (!$this->isLoggedIn()) {
            $this->redirect('/auth/login');
            return;
        }
        $role = $_SESSION['user_role'];
        match ($role) {
            'admin'                  => $this->redirect('/admin/dashboard'),
            'recruiter'              => $this->redirect('/recruiter/dashboard'),
            'student'                => $this->redirect('/student/dashboard'),
            'alumni'                 => $this->redirect('/alumni/dashboard'),
            default                  => $this->redirect('/auth/login'),
        };
    }
    public function notifications(): void
    {
        if (!$this->isLoggedIn()) {
            $this->redirect('/auth/login');
            return;
        }
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id=:uid ORDER BY sent_at DESC");
        $stmt->execute([':uid' => $_SESSION['user_id']]);
        $notifications = $stmt->fetchAll();
        // Mark all as read
        $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=:uid")->execute([':uid' => $_SESSION['user_id']]);
        $this->view('student.notifications', ['notifications' => $notifications]);
    }
}
