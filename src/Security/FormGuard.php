<?php

declare(strict_types=1);

namespace App\Security;

use App\Http\Exception\ValidationException;
use App\Http\Session;

/**
 * Одноразовый токен формы с тайм-ловушкой.
 *
 * Клиент получает токен перед показом формы и отправляет его вместе с данными.
 * Отказываем, если:
 *  - токена нет или он чужой — бот шлёт запросы напрямую, минуя форму;
 *  - форма отправлена быстрее min_seconds — человек так быстро не заполняет;
 *  - токен старше max_seconds — устаревшая форма;
 *  - токен уже использован — повтор запроса.
 */
final class FormGuard
{
    private const SESSION_KEY = '_pending_form_tokens';

    /** @param list<string> $forms */
    public function __construct(
        private readonly Session $session,
        private readonly array $forms,
        private readonly int $minSeconds,
        private readonly int $maxSeconds,
    ) {
    }

    public function supports(string $form): bool
    {
        return in_array($form, $this->forms, true);
    }

    public function issue(string $form): string
    {
        $token = bin2hex(random_bytes(16));

        $now = time();
        $tokens = array_filter(
            $this->session->get(self::SESSION_KEY, []),
            fn (array $entry): bool => $entry['issued_at'] + $this->maxSeconds > $now,
        );
        if (count($tokens) >= 16) {
            array_shift($tokens);
        }
        $tokens[$token] = ['form' => $form, 'issued_at' => $now];
        $this->session->set(self::SESSION_KEY, $tokens);

        return $token;
    }

    public function issueForClient(string $form): array
    {
        return [
            'form_token' => $this->issue($form),
            'min_delay' => $this->minSeconds,
            'expires_in' => $this->maxSeconds,
        ];
    }

    /** @throws ValidationException */
    public function verify(string $form, mixed $token): void
    {
        $tokens = $this->session->get(self::SESSION_KEY, []);
        $issued = is_string($token) ? ($tokens[$token] ?? null) : null;
        if ($issued === null || $issued['form'] !== $form) {
            $this->fail('Токен формы отсутствует или недействителен, запросите новый');
        }
        unset($tokens[$token]);
        $this->session->set(self::SESSION_KEY, $tokens);

        $age = time() - $issued['issued_at'];

        if ($age < $this->minSeconds) {
            $this->fail('Форма отправлена слишком быстро, попробуйте ещё раз');
        }

        if ($age >= $this->maxSeconds) {
            $this->fail('Форма устарела, запросите новый токен');
        }
    }

    public function minSeconds(): int
    {
        return $this->minSeconds;
    }

    public function maxSeconds(): int
    {
        return $this->maxSeconds;
    }

    private function fail(string $message): never
    {
        throw new ValidationException(['form_token' => $message]);
    }
}
