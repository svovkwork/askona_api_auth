<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Exception\HttpException;
use App\Http\JsonResponse;
use App\Http\Request;
use App\Security\CsrfTokenManager;

/**
 * Изменяющие запросы обязаны прислать CSRF-токен в заголовке X-CSRF-Token.
 * Кастомный заголовок к тому же нельзя отправить кросс-доменно без CORS.
 */
final class CsrfMiddleware implements Middleware
{
    public function __construct(private readonly CsrfTokenManager $csrf)
    {
    }

    public function handle(Request $request, callable $next, string ...$params): JsonResponse
    {
        if (!$request->isSafeMethod() && !$this->csrf->isValid($request->header('X-CSRF-Token'))) {
            throw HttpException::forbidden('Неверный или отсутствующий CSRF-токен');
        }

        return $next($request);
    }
}
