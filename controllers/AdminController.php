<?php
require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/models/UserModel.php';
require_once ROOT_PATH . '/models/CompanyModel.php';
require_once ROOT_PATH . '/models/FairEventModel.php';
require_once ROOT_PATH . '/models/AuditModel.php';
require_once ROOT_PATH . '/models/NotificationModel.php';
require_once ROOT_PATH . '/patterns/EventObserver.php';

class AdminController extends Controller
{

    private UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    // GET /admin/dashboard
    public function dashboard(): void
    {
        $this->requireAuth('admin');
        $db = Database::getInstance()->getConnection();

        $stats = [
            'total_users'      => (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn(),
            'total_students'   => (int)$db->query("SELECT COUNT(*) FROM students")->fetchColumn(),
            'total_recruiters' => (int)$db->query("SELECT COUNT(*) FROM recruiters")->fetchColumn(),
            'total_companies'  => (int)$db->query("SELECT COUNT(*) FROM companies")->fetchColumn(),
            'active_booths'    => (int)$db->query("SELECT COUNT(b.id) FROM booths b JOIN fair_events fe ON b.fair_event_id=fe.id WHERE b.queue_status='open' AND fe.is_deleted=0")->fetchColumn(),
            'active_sessions'  => (int)$db->query("SELECT COUNT(*) FROM chat_sessions WHERE status IN ('active','extended')")->fetchColumn(),
            'pending_companies' => (int)$db->query("SELECT COUNT(*) FROM companies WHERE approval_status='pending'")->fetchColumn(),
            'total_sessions'   => (int)$db->query("SELECT COUNT(*) FROM chat_sessions")->fetchColumn(),
        ];

        $recentLogs = $db->query("
            SELECT al.*, u.full_name FROM audit_logs al
            LEFT JOIN users u ON al.user_id = u.id
            ORDER BY al.logged_at DESC LIMIT 10
        ")->fetchAll();

        $this->view('admin.dashboard', compact('stats', 'recentLogs'));
    }

    // ---- USER MANAGEMENT ----

    // GET /admin/users
    public function users(): void
    {
        $this->requireAuth('admin');
        $role   = $_GET['role']   ?? '';
        $search = $_GET['search'] ?? '';
        $page   = max(1, (int)($_GET['page'] ?? 1));

        $db   = Database::getInstance()->getConnection();
        $sql  = "SELECT u.*, s.university_id FROM users u LEFT JOIN students s ON u.id = s.user_id WHERE 1=1";
        $params = [];

        if ($role) {
            $sql .= " AND u.role = :role";
            $params[':role']   = $role;
        }
        if ($search) {
            $sql .= " AND (u.full_name LIKE :q OR u.email LIKE :q OR s.university_id LIKE :q)";
            $params[':q'] = "%{$search}%";
        }

        $total = count($this->userModel->raw($sql, $params));
        $sql  .= " ORDER BY u.created_at DESC LIMIT :limit OFFSET :offset";
        $stmt  = $db->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit',  ITEMS_PER_PAGE, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * ITEMS_PER_PAGE, PDO::PARAM_INT);
        $stmt->execute();
        $users = $stmt->fetchAll();

        $this->view('admin.users', compact('users', 'role', 'search', 'page', 'total'));
    }

    // GET /admin/users/{id}/edit
    public function editUser(int $id): void
    {
        $this->requireAuth('admin');
        $user = $this->userModel->getWithProfile($id);
        if (!$user) {
            $this->flash('error', 'User not found.');
            $this->redirect('/admin/users');
        }
        $this->view('admin.edit_user', ['user' => $user, 'flash' => $this->getFlash()]);
    }

    // POST /admin/users/{id}/update
    public function updateUser(int $id): void
    {
        $this->requireAuth('admin');
        $this->userModel->update($id, [
            'full_name' => $this->input('full_name'),
            'email'     => $this->input('email'),
            'role'      => $this->input('role'),
            'status'    => $this->input('status'),
        ]);
        EventDispatcher::getInstance()->notify('user_updated', [
            'user_id' => $_SESSION['user_id'],
            'entity_type' => 'user',
            'entity_id' => $id,
        ]);
        $this->flash('success', 'User updated successfully.');
        $this->redirect("/admin/users/{$id}/edit");
    }

    // POST /admin/users/{id}/delete
    public function deleteUser(int $id): void
    {
        $this->requireAuth('admin');
        $this->userModel->delete($id);
        EventDispatcher::getInstance()->notify('user_deleted', [
            'user_id' => $_SESSION['user_id'],
            'entity_type' => 'user',
            'entity_id' => $id,
        ]);
        $this->flash('success', 'User deleted.');
        $this->redirect('/admin/users');
    }

    // POST /admin/users/{id}/blacklist
    public function blacklistUser(int $id): void
    {
        $this->requireAuth('admin');
        $this->userModel->updateStatus($id, 'blacklisted');
        $user = $this->userModel->find($id);
        EventDispatcher::getInstance()->notify('blacklisted', [
            'user_id' => $id,
            'entity_type' => 'user',
            'entity_id' => $id,
            'message' => 'Your account has been suspended.'
        ]);
        $this->flash('success', 'User blacklisted.');
        $this->redirect('/admin/users');
    }

    // ---- COMPANY MANAGEMENT ----

    // GET /admin/companies
    public function companies(): void
    {
        $this->requireAuth('admin');
        $db = Database::getInstance()->getConnection();
        $filter = $_GET['status'] ?? '';
        
        $sql = "SELECT c.*, u.full_name AS approved_by_name, 
                (SELECT COUNT(*) FROM booth_applications ba WHERE ba.company_id = c.id) as events_count 
                FROM companies c LEFT JOIN users u ON c.approved_by = u.id";
        if ($filter) $sql .= " WHERE c.approval_status = " . $db->quote($filter);
        $sql .= " ORDER BY c.created_at DESC";
        $companies = $db->query($sql)->fetchAll();
        $this->view('admin.companies', compact('companies', 'filter'));
    }

    // POST /admin/companies/{id}/approve
    public function approveCompany(int $id): void
    {
        $this->requireAuth('admin');
        $db = Database::getInstance()->getConnection();
        $db->beginTransaction();
        try {
            // 1. Approve company
            $db->prepare("UPDATE companies SET approval_status='approved', approved_by=:admin, approved_at=NOW() WHERE id=:id")
                ->execute([':admin' => $_SESSION['user_id'], ':id' => $id]);

            // 2. Fetch pending booth applications
            $apps = $db->prepare("SELECT ba.* FROM booth_applications ba JOIN fair_events fe ON ba.fair_event_id=fe.id WHERE ba.company_id=:id AND ba.status='pending' AND fe.is_deleted=0");
            $apps->execute([':id' => $id]);
            
            $stmtBooth = $db->prepare("
                INSERT INTO booths (company_id, fair_event_id, sponsorship_tier, queue_status) 
                VALUES (:cid, :eid, :tier, 'closed')
            ");
            $stmtAppUpdate = $db->prepare("UPDATE booth_applications SET status='approved' WHERE id=:appid");

            // 3. Create booths and update application status
            foreach ($apps->fetchAll() as $app) {
                $stmtBooth->execute([
                    ':cid'  => $app['company_id'],
                    ':eid'  => $app['fair_event_id'],
                    ':tier' => $app['requested_tier']
                ]);
                $stmtAppUpdate->execute([':appid' => $app['id']]);
            }

            $db->commit();
            $this->flash('success', 'Company approved and booths created for selected events.');
        } catch (Exception $e) {
            $db->rollBack();
            $this->flash('error', 'Failed to approve company.');
        }
        $this->redirect('/admin/companies');
    }

    // POST /admin/companies/{id}/reject
    public function rejectCompany(int $id): void
    {
        $this->requireAuth('admin');
        $db = Database::getInstance()->getConnection();
        $db->beginTransaction();
        try {
            $db->prepare("UPDATE companies SET approval_status='rejected' WHERE id=:id")->execute([':id' => $id]);
            $db->prepare("UPDATE booth_applications SET status='rejected' WHERE company_id=:id AND status='pending'")->execute([':id' => $id]);
            $db->commit();
            $this->flash('success', 'Company rejected.');
        } catch (Exception $e) {
            $db->rollBack();
            $this->flash('error', 'Failed to reject company.');
        }
        $this->redirect('/admin/companies');
    }

    // ---- FAIR EVENTS ----

    // GET /admin/events
    public function events(): void
    {
        $this->requireAuth('admin');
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
            ORDER BY start_datetime DESC
        ")->fetchAll();
        $this->view('admin.events', ['events' => $events, 'flash' => $this->getFlash()]);
    }

    // POST /admin/events/create
    public function createEvent(): void
    {
        $this->requireAuth('admin');
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            INSERT INTO fair_events (title, description, start_datetime, end_datetime, category, status, created_by)
            VALUES (:title, :desc, :start, :end, :cat, 'upcoming', :creator)
        ");
        $stmt->execute([
            ':title'   => $this->input('title'),
            ':desc'    => $this->input('description'),
            ':start'   => $this->input('start_datetime'),
            ':end'     => $this->input('end_datetime'),
            ':cat'     => $this->input('category'),
            ':creator' => $_SESSION['user_id'],
        ]);
        $this->flash('success', 'Event created!');
        $this->redirect('/admin/events');
    }

    // POST /admin/events/{id}/update
    public function updateEvent(int $id): void
    {
        $this->requireAuth('admin');
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            UPDATE fair_events SET title=:title, description=:desc, start_datetime=:start, end_datetime=:end, category=:cat
            WHERE id=:id
        ");
        $stmt->execute([
            ':title'   => $this->input('title'),
            ':desc'    => $this->input('description'),
            ':start'   => $this->input('start_datetime'),
            ':end'     => $this->input('end_datetime'),
            ':cat'     => $this->input('category'),
            ':id'      => $id
        ]);
        $this->flash('success', 'Event updated successfully!');
        $this->redirect('/admin/events');
    }

    // POST /admin/events/{id}/delete
    public function deleteEvent(int $id): void
    {
        $this->requireAuth('admin');
        $db = Database::getInstance()->getConnection();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("UPDATE fair_events SET is_deleted = 1 WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $db->commit();
            $this->flash('success', 'Event deleted successfully.');
        } catch (Exception $e) {
            $db->rollBack();
            $this->flash('error', 'Failed to delete event: ' . $e->getMessage());
        }
        $this->redirect('/admin/events');
    }

    // ---- REPORTS ----

    // GET /admin/reports
    public function reports(): void
    {
        $this->requireAuth('admin');
        $db = Database::getInstance()->getConnection();

        $sessionStats = $db->query("
            SELECT c.name AS company, COUNT(cs.id) AS sessions,
                   AVG(cs.duration_minutes) AS avg_duration,
                   COUNT(CASE WHEN cs.status='completed' THEN 1 END) AS completed
            FROM chat_sessions cs
            JOIN booths b ON cs.booth_id = b.id
            JOIN companies c ON b.company_id = c.id
            GROUP BY c.name ORDER BY sessions DESC
        ")->fetchAll();

        $topStudents = $db->query("
            SELECT u.full_name, s.university_id, s.major,
                   COUNT(cs.id) AS sessions,
                   AVG(cr.overall_score) AS avg_score
            FROM students s
            JOIN users u ON s.user_id = u.id
            LEFT JOIN chat_sessions cs ON cs.student_id = s.id
            LEFT JOIN candidate_ratings cr ON cr.student_id = s.id
            GROUP BY s.id ORDER BY avg_score DESC LIMIT 20
        ")->fetchAll();

        $this->view('admin.reports', compact('sessionStats', 'topStudents'));
    }

    // GET /admin/audit
    public function auditLog(): void
    {
        $this->requireAuth('admin');
        $db   = Database::getInstance()->getConnection();
        $page = max(1, (int)($_GET['page'] ?? 1));
        $offset = ($page - 1) * 20;
        $logs = $db->query("
            SELECT al.*, u.full_name FROM audit_logs al
            LEFT JOIN users u ON al.user_id = u.id
            ORDER BY al.logged_at DESC LIMIT 20 OFFSET {$offset}
        ")->fetchAll();
        $total = (int)$db->query("SELECT COUNT(*) FROM audit_logs")->fetchColumn();
        $this->view('admin.audit', compact('logs', 'page', 'total'));
    }
}
