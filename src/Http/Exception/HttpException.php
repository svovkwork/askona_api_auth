<?php

declare(strict_types=1);

namespace App\Http\Exception;

/**
 * Исключение, которое превращается в HTTP-ответ с нужным статусом.
 * Сообщение показывается клиенту, поэтому в нём не должно быть внутренних деталей.
 */
class HttpException extends \RuntimeException
{
    /** @param array<string, string> $headers */
    public function __construct(
        private readonly int $status,
        string $message,
        private readonly array $headers = [],
    ) {
        parent::__construct($message);
    }

    public static function badRequest(string $message = 'Некорректный запрос'): self
    {
        return new self(400, $message);
    }

    public static function unauthorized(string $message = 'Требуется авторизация'): self
    {
        return new self(401, $message);
    }

    public static function forbidden(string $message = 'Доступ запрещён'): self
    {
        return new self(403, $message);
    }

    public static function notFound(string $message = 'Не найдено'): self
    {
        return new self(404, $message);
    }

    /** @param list<string> $allowed */
    public static function methodNotAllowed(array $allowed): self
    {
        return new self(405, 'Метод не поддерживается', ['Allow' => implode(', ', $allowed)]);
    }

    public static function payloadTooLarge(): self
    {
        return new self(413, 'Слишком большой запрос');
    }

    public static function unsupportedMediaType(): self
    {
        return new self(415, 'Ожидается Content-Type: application/json');
    }

    public static function tooManyRequests(int $retryAfter, string $message = 'Слишком много запросов, попробуйте позже'): self
    {
        return new self(429, $message, ['Retry-After' => (string) max(1, $retryAfter)]);
    }

    public function status(): int
    {
        return $this->status;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return ['message' => $this->getMessage()];
    }
}
