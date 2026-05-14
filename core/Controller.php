<?php
abstract class Controller
{

    // Render a view with data to respond the user (send )
    protected function view(string $view, array $data = [], string $layout = 'default'): void
    {
        extract($data);    
        $viewPath = ROOT_PATH . '/views/' . str_replace('.', '/', $view) . '.php';
        if (!file_exists($viewPath)) {
            die("View not found: {$viewPath}");
        }
        if ($layout === 'none') {
            require $viewPath;
        } else {
            $content    = $viewPath;
            $layoutFile = ROOT_PATH . '/views/layouts/' . $layout . '.php';
            if (!file_exists($layoutFile)) {
                $layoutFile = ROOT_PATH . '/views/layouts/main.php';  
            }
            require $layoutFile;
        }
    }

    // Redirect helper
    protected function redirect(string $path): void
    {
        header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
        exit;
    }

    // JSON response (for AJAX)
    protected function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode); // 200 success
        header('Content-Type: application/json'); // to know that it is data not a page 
        echo json_encode($data);
        exit;
    }

    // Check if request is AJAX
    protected function isAjax(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    // Get POST data sanitized
    protected function input(string $key, mixed $default = null): mixed
    {
        $value = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_string($value) ? htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8') : $value;
    }

    // Require auth — redirect if not logged in
    protected function requireAuth(string $role = ''): array
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/auth/login');
        }
        if ($role && $_SESSION['user_role'] !== $role) {
            $this->redirect('/auth/unauthorized');
        }
        return $_SESSION;
    }

    // Check if user is logged in
    protected function isLoggedIn(): bool
    {
        return isset($_SESSION['user_id']);
    }

    // Flash messages
    protected function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    // Get & clear flash
    protected function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    // Validate required fields
    protected function validate(array $data, array $rules): array
    {
        $errors = [];
        foreach ($rules as $field => $rule) {
            if (str_contains($rule, 'required') && empty($data[$field])) {
                $errors[$field] = ucfirst($field) . ' is required.';
            }
            if (!empty($data[$field]) && str_contains($rule, 'email') && !filter_var($data[$field], FILTER_VALIDATE_EMAIL)) {
                $errors[$field] = 'Invalid email format.';
            }
            if (!empty($data[$field]) && preg_match('/min:(\d+)/', $rule, $m) && strlen($data[$field]) < (int)$m[1]) {
                $errors[$field] = ucfirst($field) . " must be at least {$m[1]} characters.";
            }
        }
        return $errors;
    }
}
