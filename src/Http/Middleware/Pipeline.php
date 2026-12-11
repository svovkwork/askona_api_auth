<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\JsonResponse;
use App\Http\Request;
use Psr\Container\ContainerInterface;

/**
 * Собирает цепочку middleware вокруг конечного обработчика.
 */
final class Pipeline
{
    public function __construct(private readonly ContainerInterface $container)
    {
    }

    /**
     * @param list<string>                   $middleware «Класс» или «Класс:парам1,парам2»
     * @param callable(Request): JsonResponse $destination
     */
    public function process(Request $request, array $middleware, callable $destination): JsonResponse
    {
        $next = $destination;

        foreach (array_reverse($middleware) as $entry) {
            [$id, $params] = array_pad(explode(':', $entry, 2), 2, '');

            /** @var Middleware $instance */
            $instance = $this->container->get($id);
            $params = $params === '' ? [] : explode(',', $params);

            $next = static fn (Request $request): JsonResponse => $instance->handle($request, $next, ...$params);
        }

        return $next($request);
    }
}
