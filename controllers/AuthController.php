<?php
require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/models/UserModel.php';
require_once ROOT_PATH . '/patterns/UserFactory.php';
require_once ROOT_PATH . '/patterns/EventObserver.php';

class AuthController extends Controller
{

    private UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function loginForm(): void
    {
        if ($this->isLoggedIn()) $this->redirect('/dashboard');
        $this->view('auth.login', ['flash' => $this->getFlash()], 'auth');
    }

    public function login(): void
    {
        $email    = $this->input('email');
        $password = $_POST['password'] ?? '';

        $errors = $this->validate($_POST, ['email' => 'required|email', 'password' => 'required']);
        if ($errors) {
            $this->view('auth.login', ['errors' => $errors, 'old' => $_POST], 'auth');
            return;
        }

        $user = $this->userModel->findByEmail($email);
        if (!$user || !$this->userModel->verifyPassword($password, $user['password_hash'])) {
            $this->view('auth.login', ['errors' => ['email' => 'Invalid email or password.'], 'old' => $_POST], 'auth');
            return;
        }
        if ($user['status'] === 'blacklisted') {
            $this->view('auth.login', ['errors' => ['email' => 'Your account has been suspended. Contact admin.']], 'auth');
            return;
        }
        if ($user['status'] === 'inactive') {
            $this->view('auth.login', ['errors' => ['email' => 'Your account is inactive. Contact admin.']], 'auth');
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user_id']    = $user['id'];
        $_SESSION['user_role']  = $user['role'];
        $_SESSION['user_name']  = $user['full_name'];
        $_SESSION['user_email'] = $user['email'];

        EventDispatcher::getInstance()->notify('user_login', [
            'user_id' => $user['id'],
            'entity_type' => 'user',
            'entity_id' => $user['id'],
        ]);
        $this->redirect('/dashboard');
    }

    public function registerForm(): void
    {
        if ($this->isLoggedIn()) $this->redirect('/dashboard');
        $db = Database::getInstance()->getConnection();
        $approvedCompanies = $db->query("SELECT id, name, industry FROM companies WHERE approval_status='approved' ORDER BY name")->fetchAll();
        $this->view('auth.register', ['flash' => $this->getFlash(), 'approvedCompanies' => $approvedCompanies], 'auth');
    }

    public function register(): void
    {
        $role = $_POST['role'] ?? '';
        $allowedRoles = ['student', 'recruiter', 'alumni'];

        $rules = [
            'full_name' => 'required',
            'email'     => 'required|email',
            'password'  => 'required|min:6',
            'role'      => 'required',
        ];

        // university_id مطلوب بس للـ student
        if ($role === 'student') {
            $rules['university_id'] = 'required';
        }

        $errors = $this->validate($_POST, $rules);

        if ($_POST['password'] !== $_POST['confirm_password']) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }
        if (!in_array($role, $allowedRoles)) {
            $errors['role'] = 'Invalid role selected.';
        }

        // Validate company for recruiter
        if ($role === 'recruiter') {
            $companyId = (int)($_POST['company_id'] ?? 0);
            if (!$companyId) {
                $errors['company_id'] = 'Please select your company.';
            } else {
                $db2 = Database::getInstance()->getConnection();
                $chk = $db2->prepare("SELECT id FROM companies WHERE id=:id AND approval_status='approved'");
                $chk->execute([':id' => $companyId]);
                if (!$chk->fetch()) $errors['company_id'] = 'Invalid or unapproved company.';
            }
        }

        if (!$errors) {
            if ($this->userModel->findByEmail($_POST['email'])) {
                $errors['email'] = 'This email is already registered.';
            }
            if ($role === 'student' && !empty($_POST['university_id'])) {
                if ($this->userModel->findByUniversityId($_POST['university_id'])) {
                    $errors['university_id'] = 'This University ID is already registered.';
                }
            }
        }

        if ($errors) {
            $db3 = Database::getInstance()->getConnection();
            $approvedCompanies = $db3->query("SELECT id, name, industry FROM companies WHERE approval_status='approved' ORDER BY name")->fetchAll();
            $this->view('auth.register', ['errors' => $errors, 'old' => $_POST, 'approvedCompanies' => $approvedCompanies], 'auth');
            return;
        }

        $db = Database::getInstance()->getConnection();
        $db->beginTransaction();
        try {
            // 1. Create base user — بدون university_id لأنه اتنقل لـ students
            $userId = $this->userModel->createUser([
                'email'     => $_POST['email'],
                'password'  => $_POST['password'],
                'full_name' => $_POST['full_name'],
                'role'      => $role,
            ]);

            // 2. Factory بتعمل الـ profile المناسب
            $profileFactory = UserProfileFactory::create($role);
            // Pass company_id for recruiter
            if ($role === 'recruiter') {
                $_POST['company_id'] = (int)($_POST['company_id'] ?? 0);
            }
            $profileFactory->create($userId, $_POST);

            $db->commit();

            EventDispatcher::getInstance()->notify('user_registered', [
                'user_id'     => $userId,
                'entity_type' => 'user',
                'entity_id'   => $userId,
                'message'     => 'Welcome to Virtual Career Fair! Your account has been created.',
            ]);

            $this->flash('success', 'Account created! Please login.');
            $this->redirect('/auth/login');
        } catch (Exception $e) {
            $db->rollBack();
            $this->view('auth.register', ['errors' => ['general' => 'Registration failed. Try again.'], 'old' => $_POST], 'auth');
        }
    }

    public function logout(): void
    {
        $userId = $_SESSION['user_id'] ?? null;
        if ($userId) {
            EventDispatcher::getInstance()->notify('user_logout', [
                'user_id' => $userId,
                'entity_type' => 'user',
                'entity_id' => $userId,
            ]);
        }
        session_destroy();
        $this->redirect('/auth/login');
    }

    public function unauthorized(): void
    {
        http_response_code(403);
        $this->view('errors.403', [], 'auth');
    }
}
