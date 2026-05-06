<?php
declare(strict_types=1);

namespace App\Core;

class Router
{
    private array $routes = [];

    public function get(string $pattern, callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function delete(string $pattern, callable $handler): void
    {
        $this->add('DELETE', $pattern, $handler);
    }

    private function add(string $method, string $pattern, callable $handler): void
    {
        $this->routes[] = [
            'method' => $method,
            'pattern' => $pattern,
            'regex' => $this->compile($pattern),
            'handler' => $handler,
        ];
    }

    public function dispatch(Request $request): void
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method()) {
                continue;
            }

            if (!preg_match($route['regex'], $request->path(), $matches)) {
                continue;
            }

            $parameters = [];

            foreach ($matches as $key => $value) {
                if (!is_string($key)) {
                    continue;
                }

                $parameters[] = urldecode($value);
            }

            $response = call_user_func_array($route['handler'], array_merge([$request], $parameters));

            if (is_string($response)) {
                Response::html($response);
            }

            return;
        }

        $isApiRequest = strpos($request->path(), '/api/') === 0;

        if ($isApiRequest) {
            Response::json([
                'success' => false,
                'message' => 'The requested API endpoint was not found.',
            ], 404);
        }

        Response::html('<h1>404</h1><p>Page not found.</p>', 404);
    }

    private function compile(string $pattern): string
    {
        $pattern = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $pattern);

        return '#^' . $pattern . '$#';
    }
}
