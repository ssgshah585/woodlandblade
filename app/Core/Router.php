<?php
declare(strict_types=1);

namespace App\Core;

class Router
{
    private array $routes = [];

    public function get(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('GET', $pattern, $handler, $middleware);
    }

    public function post(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('POST', $pattern, $handler, $middleware);
    }

    private function addRoute(string $method, string $pattern, array|callable $handler, array $middleware): void
    {
        $normalized = '/' . trim($pattern, '/');
        if ($normalized === '') {
            $normalized = '/';
        }

        $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $normalized);
        $regex = '#^' . $regex . '$#';

        $this->routes[$method][] = [
            'pattern' => $normalized,
            'regex' => $regex,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $request->path();

        if ($method === 'HEAD') {
            $method = 'GET';
        }

        $candidates = $this->routes[$method] ?? [];
        foreach ($candidates as $route) {
            if (preg_match($route['regex'], $path, $matches)) {
                $params = [];
                foreach ($matches as $k => $v) {
                    if (!is_int($k)) {
                        $params[$k] = $v;
                    }
                }

                foreach ($route['middleware'] as $mw) {
                    if (is_array($mw)) {
                        [$mwClass, $mwArg] = $mw;
                        $instance = new $mwClass();
                        $allowed = $instance->handle($request, $mwArg);
                    } else {
                        $instance = new $mw();
                        $allowed = $instance->handle($request);
                    }
                    if ($allowed === false) {
                        return;
                    }
                }

                $handler = $route['handler'];
                if (is_array($handler)) {
                    [$controllerClass, $action] = $handler;
                    $controller = new $controllerClass();
                    $controller->$action($request, $params);
                } else {
                    $handler($request, $params);
                }
                return;
            }
        }

        // Check database URL redirects (SEO changed product/category slugs)
        if ($method === 'GET') {
            try {
                $redirect = Database::fetchOne(
                    'SELECT new_path, status_code FROM url_redirects WHERE old_path = ? LIMIT 1',
                    [$path]
                );
                if ($redirect) {
                    Database::execute('UPDATE url_redirects SET hit_count = hit_count + 1 WHERE old_path = ?', [$path]);
                    Response::redirect($redirect['new_path'], (int) $redirect['status_code']);
                }
            } catch (\Throwable) {
                // Ignore DB error if DB not yet initialized
            }
        }

        if ($request->isAjax()) {
            Response::json(['error' => 'Endpoint not found'], 404);
            return;
        }
        Response::notFound();
    }
}

