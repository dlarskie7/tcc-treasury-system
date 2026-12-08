<?php
declare(strict_types=1);

namespace App\Core;

use App\Core\Middleware\CsrfMiddleware;
use App\Core\Middleware\RoleMiddleware;
use App\Domain\Role;

/**
 * Maps "METHOD + path" to a controller method.
 *
 *   $router->get('admin/colleges', [CollegeController::class, 'index']);
 *   $router->post('admin/colleges/{id}/delete', [CollegeController::class, 'destroy']);
 *
 * {id} matches a whole number and is passed to the controller method as an int;
 * {name} matches any text without "/".
 * Routes can be grouped to share a path prefix and middleware ('role:admin', 'role:teacher', 'role:student', or 'role:student,treasury' for either).
 * The CSRF check is added automatically to every POST route.
 */
final class Router
{
    /** @var array<int, array{method:string, regex:string, handler:array, middleware:array}> */
    private array $routes = [];
    private string $prefix = '';
    private array $groupMiddleware = [];

    public function __construct(private Auth $auth)
    {
    }

    public function get(string $pattern, array $handler, array $middleware = []): void
    {
        $this->add('GET', $pattern, $handler, $middleware);
    }

    public function post(string $pattern, array $handler, array $middleware = []): void
    {
        $this->add('POST', $pattern, $handler, $middleware);
    }

    /**
     * @param array{prefix?:string, middleware?:array} $options
     */
    public function group(array $options, callable $routes): void
    {
        $previousPrefix = $this->prefix;
        $previousMiddleware = $this->groupMiddleware;

        $this->prefix = trim($previousPrefix . '/' . trim($options['prefix'] ?? '', '/'), '/');
        $this->groupMiddleware = array_merge($previousMiddleware, $options['middleware'] ?? []);

        $routes($this);

        $this->prefix = $previousPrefix;
        $this->groupMiddleware = $previousMiddleware;
    }

    private function add(string $method, string $pattern, array $handler, array $middleware): void
    {
        $full = trim($this->prefix . '/' . trim($pattern, '/'), '/');
        // preg_quote escapes the braces, so look for the escaped placeholders
        $regex = str_replace(['\{id\}', '\{name\}'], ['(\d+)', '([^/]+)'], preg_quote($full, '#'));

        $this->routes[] = [
            'method' => $method,
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
            'middleware' => array_merge($this->groupMiddleware, $middleware),
        ];
    }

    public function dispatch(Request $request): Response
    {
        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path(), $m)) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $request->method()) {
                continue;
            }
            array_shift($m);
            $params = array_map(static fn($v) => ctype_digit($v) ? (int) $v : $v, $m);

            return $this->runThroughMiddleware($request, $route, $params);
        }

        return $pathMatched ? $this->error(405, 'Method not allowed') : $this->error(404, 'Page not found');
    }

    private function runThroughMiddleware(Request $request, array $route, array $params): Response
    {
        // CSRF first, then the route's own middleware, then the controller.
        $stack = [new CsrfMiddleware()];
        foreach ($route['middleware'] as $m) {
            $stack[] = $this->resolve($m);
        }

        $controllerCall = function (Request $request) use ($route, $params): Response {
            [$class, $method] = $route['handler'];
            $controller = new $class($request, $this->auth);
            $result = $controller->$method(...$params);
            return $result instanceof Response ? $result : Response::html((string) $result);
        };

        // Wrap the controller call in each middleware, innermost first.
        $next = $controllerCall;
        foreach (array_reverse($stack) as $middleware) {
            $inner = $next;
            $next = static function (Request $r) use ($middleware, $inner): Response {
                return $middleware->handle($r, $inner);
            };
        }
        return $next($request);
    }

    private function resolve($middleware): MiddlewareInterface
    {
        if ($middleware instanceof MiddlewareInterface) {
            return $middleware;
        }
        if (is_string($middleware) && str_starts_with($middleware, 'role:')) {
            return new RoleMiddleware(array_map(static fn(string $r) => Role::from(trim($r)), explode(',', substr($middleware, 5))), $this->auth);
        }
        throw new \InvalidArgumentException('Unknown middleware: ' . (is_string($middleware) ? $middleware : gettype($middleware)));
    }

    private function error(int $status, string $message): Response
    {
        $html = View::render('layouts/plain', [
            'pageTitle' => $status,
            'content' => View::render('errors/error', ['status' => $status, 'message' => $message]),
        ]);
        return Response::html($html, $status);
    }
}
