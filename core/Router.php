<?php
class Router
{
    private array $routes = [];

    public function get(string $path, string $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, string $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }
    // Routing process 
    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];  // Get or post 
        $uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);  // See Url that the user write it 

        // Strip base path
        $basePath = '/public';   //delete public let say public 
        if (str_starts_with($uri, $basePath)) {
            $uri = substr($uri, strlen($basePath));
        }
        $uri = '/' . trim($uri, '/');
        if ($uri === '') $uri = '/';

        $routes = $this->routes[$method] ?? [];   // it takes all of the routes depend on get or post from index.php

        // Exact match.  
        // After showing all routes it searchs about what it want 
        if (isset($routes[$uri])) {
            $this->handle($routes[$uri], []);  // if it exists so this line that found it and handle function executes 
            return;
        }

        // Pattern match (e.g. /booth/{id}). understand the url 
        foreach ($routes as $route => $handler) {
            $pattern = preg_replace('/\{[^}]+\}/', '([^/]+)', $route);
            $pattern = '#^' . $pattern . '$#';
            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches);
                $this->handle($handler, $matches);
                return;
            }
        }

        // 404
        http_response_code(404);
        require ROOT_PATH . '/views/errors/404.php';
    }

    private function handle(string $handler, array $params): void
    {
        [$controllerName, $method] = explode('@', $handler);  // ده لوحده و ده لوحده 
        $controllerFile = ROOT_PATH . '/controllers/' . $controllerName . '.php';

        if (!file_exists($controllerFile)) {      //if the file doesn't exist it will give errer (die)
            die("Controller not found: {$controllerName}");
        }
        require_once $controllerFile;

        $controller = new $controllerName();
        if (!method_exists($controller, $method)) { // if method doesn't exist it will give error (die)
            die("Method {$method} not found in {$controllerName}");
        }
        $controller->$method(...$params);
    }
}
