<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Exception\HttpException;
use App\Http\JsonResponse;
use App\Http\Request;

/**
 * Превращает исключения в JSON-ответ формата {"error": {...}}.
 * Непредвиденные ошибки пишутся в лог, клиенту — без подробностей.
 */
final class ErrorHandlerMiddleware implements Middleware
{
    public function __construct(private readonly bool $debug)
    {
    }

    public function handle(Request $request, callable $next, string ...$params): JsonResponse
    {
        try {
            return $next($request);
        } catch (HttpException $e) {
            return new JsonResponse(['error' => $e->payload()], $e->status(), $e->headers());
        } catch (\Throwable $e) {
            error_log((string) $e);

            $message = $this->debug ? $e->getMessage() : 'Внутренняя ошибка сервера';

            return new JsonResponse(['error' => ['message' => $message]], 500);
        }
    }
}
