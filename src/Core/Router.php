<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];

    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    private function add(string $method, string $path, array $handler, array $middleware): void
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $this->normalize($path),
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $this->normalize($request->path());

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $params = $this->match($route['path'], $path);
            if ($params === null) {
                continue;
            }

            foreach ($route['middleware'] as $middleware) {
                if (is_array($middleware)) {
                    $class = $middleware[0] ?? null;
                    $roles = $middleware[1] ?? [];
                    if (is_string($class) && class_exists($class)) {
                        $request->setAttribute('_roles', is_array($roles) ? $roles : [$roles]);
                        (new $class())->handle($request);
                    }
                } elseif (is_string($middleware) && class_exists($middleware)) {
                    (new $middleware())->handle($request);
                }
            }

            [$controllerClass, $action] = $route['handler'];
            $controller = new $controllerClass();
            $controller->$action($request, ...$params);
            return;
        }

        http_response_code(404);
        View::render('errors/error', [
            'title' => 'Not Found',
            'code' => 404,
            'message' => 'The page you requested does not exist.',
        ]);
    }

    private function normalize(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '/' ? '/' : rtrim($path, '/');
    }

    private function match(string $routePath, string $requestPath): ?array
    {
        $pattern = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $routePath);
        $pattern = '#^' . $pattern . '$#';

        if (!preg_match($pattern, $requestPath, $matches)) {
            return null;
        }

        return array_values(array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));
    }
}