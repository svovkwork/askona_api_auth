<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Entity\User;
use App\Http\Exception\HttpException;
use App\Http\JsonResponse;
use App\Http\Request;
use App\Security\FormGuard;
use App\Security\RateLimiter;

/**
 * Защита формы: сначала лимит отправок, потом одноразовый токен формы
 * с тайм-ловушкой. Имя формы передаётся параметром: «FormGuardMiddleware:login».
 */
final class FormGuardMiddleware implements Middleware
{
    /** @param array<string, array{max_attempts: int, decay_seconds: int}> $limits */
    public function __construct(
        private readonly FormGuard $formGuard,
        private readonly RateLimiter $limiter,
        private readonly array $limits,
    ) {
    }

    public function handle(Request $request, callable $next, string ...$params): JsonResponse
    {
        $form = $params[0] ?? '';
        $limit = $this->limits[$form] ?? throw new \LogicException("Для формы «{$form}» не настроены лимиты");

        // Авторизованного ограничиваем по аккаунту, гостя — по IP.
        $user = $request->attribute('user');
        $key = sprintf('form:%s:%s', $form, $user instanceof User ? 'user:' . $user->id : 'ip:' . $request->ip());

        if (!$this->limiter->hit($key, $limit['decay_seconds'], $limit['max_attempts'])) {
            throw HttpException::tooManyRequests($this->limiter->availableIn($key));
        }

        $this->formGuard->verify($form, $request->input('form_token'));

        return $next($request);
    }
}
