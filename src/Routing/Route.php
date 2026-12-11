<?php

declare(strict_types=1);

namespace App\Routing;

final class Route
{
    private readonly string $pattern;

    /** @var list<string> */
    private array $middleware = [];

    /** @param array{0: class-string, 1: string} $handler [контроллер, метод] */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $handler,
    ) {
        // /api/forms/{form}/token → #^/api/forms/(?P<form>[^/]+)/token$#
        $this->pattern = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $path) . '$#';
    }

    /** Middleware в формате «Класс» или «Класс:параметр». */
    public function middleware(string ...$middleware): self
    {
        array_push($this->middleware, ...$middleware);

        return $this;
    }

    /** @return list<string> */
    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    /** @return array<string, string>|null параметры пути или null, если путь не подходит */
    public function matchPath(string $path): ?array
    {
        if (preg_match($this->pattern, $path, $matches) !== 1) {
            return null;
        }

        return array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
    }
}
