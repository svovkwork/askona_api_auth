<?php

declare(strict_types=1);

namespace App\Routing;

use App\Http\Exception\HttpException;

final class Router
{
    /** @var list<Route> */
    private array $routes = [];

    /** @param array{0: class-string, 1: string} $handler */
    public function get(string $path, array $handler): Route
    {
        return $this->add('GET', $path, $handler);
    }

    /** @param array{0: class-string, 1: string} $handler */
    public function post(string $path, array $handler): Route
    {
        return $this->add('POST', $path, $handler);
    }

    /** @param array{0: class-string, 1: string} $handler */
    public function patch(string $path, array $handler): Route
    {
        return $this->add('PATCH', $path, $handler);
    }

    /**
     * @return array{0: Route, 1: array<string, string>}
     *
     * @throws HttpException 404 — путь не найден, 405 — путь есть, но метод другой
     */
    public function match(string $method, string $path): array
    {
        $allowed = [];

        foreach ($this->routes as $route) {
            $params = $route->matchPath($path);
            if ($params === null) {
                continue;
            }

            if ($route->method === $method) {
                return [$route, $params];
            }

            $allowed[] = $route->method;
        }

        if ($allowed !== []) {
            throw HttpException::methodNotAllowed(array_values(array_unique($allowed)));
        }

        throw HttpException::notFound('Маршрут не найден');
    }

    /** @param array{0: class-string, 1: string} $handler */
    private function add(string $method, string $path, array $handler): Route
    {
        return $this->routes[] = new Route($method, $path, $handler);
    }
}
