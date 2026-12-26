<?php
declare(strict_types=1);

namespace App\Core;

class Router
{
    private array $routes = [];

    public function get(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function put(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('DELETE', $path, $handler, $middleware);
    }

    public function add(string $method, string $path, callable|array $handler, array $middleware = []): void
    {
        $pattern = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $path);
        $regex = '#^' . $pattern . '$#';

        $this->routes[] = [
            'method'     => strtoupper($method),
            'path'       => $path,
            'regex'      => $regex,
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $request->path();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['regex'], $path, $matches)) {
                $params = [];
                foreach ($matches as $k => $v) {
                    if (is_string($k)) {
                        $params[$k] = $v;
                    }
                }

                // Run middleware chain
                foreach ($route['middleware'] as $mwSpec) {
                    $this->runMiddleware($mwSpec, $request);
                }

                $handler = $route['handler'];
                if (is_array($handler)) {
                    [$class, $action] = $handler;
                    $controller = new $class();
                    $controller->$action($request, $params);
                } else {
                    $handler($request, $params);
                }
                return;
            }
        }

        if ($request->wantsJson()) {
            Response::json(['success' => false, 'message' => 'Endpoint not found.'], 404);
            return;
        }

        Response::html(View::renderStandalone('errors/404', ['title' => 'Page Not Found']), 404);
    }

    private function runMiddleware(string $spec, Request $request): void
    {
        $parts = explode(':', $spec, 2);
        $name = $parts[0];
        $arg = $parts[1] ?? '';

        $map = [
            'auth'   => \App\Middleware\AuthMiddleware::class,
            'role'   => \App\Middleware\RoleMiddleware::class,
            'csrf'   => \App\Middleware\CsrfMiddleware::class,
            'tenant' => \App\Middleware\TenantMiddleware::class,
        ];

        if (!isset($map[$name])) {
            throw new \RuntimeException("Unknown middleware: {$name}");
        }

        $mwClass = $map[$name];
        $mw = new $mwClass();
        $mw->handle($request, $arg);
    }
}
