<?php

declare(strict_types=1);

namespace SkyNet\Core;

/**
 * Tiny method+path router. Controllers are resolved lazily so that only the
 * controller actually serving the request is instantiated.
 */
final class Router
{
    /** @var array<string, array<string, callable|array>> */
    private array $routes = ['GET' => [], 'POST' => []];

    public function get(string $path, array $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, array $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function dispatch(Request $request): void
    {
        $handler = $this->routes[$request->method][$request->path] ?? null;

        if ($handler === null) {
            http_response_code(404);
            echo (new View())->render('error', [
                'title'   => '404 — Sector Not Found',
                'message' => "No route registered for {$request->method} {$request->path}.",
            ]);
            return;
        }

        [$class, $method] = $handler;
        $controller = new $class();
        echo $controller->{$method}($request);
    }
}
