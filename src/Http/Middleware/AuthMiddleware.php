<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Exception\HttpException;
use App\Http\JsonResponse;
use App\Http\Request;
use App\Service\AuthService;

/**
 * Пускает дальше только авторизованного пользователя
 * и кладёт его в атрибут запроса «user».
 */
final class AuthMiddleware implements Middleware
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function handle(Request $request, callable $next, string ...$params): JsonResponse
    {
        $user = $this->auth->currentUser() ?? throw HttpException::unauthorized();

        return $next($request->withAttribute('user', $user));
    }
}
