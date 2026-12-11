<?php

declare(strict_types=1);

namespace App\Http;

final class JsonResponse
{
    /**
     * Флаги HEX_* экранируют < > & ' " — даже если JSON по ошибке
     * отрендерят как HTML, внедрить разметку не получится.
     */
    private const JSON_FLAGS = JSON_THROW_ON_ERROR
        | JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT;

    /** @var array<string, string> */
    private array $headers = ['Content-Type' => 'application/json; charset=utf-8'];

    /** @param array<string, string> $headers */
    public function __construct(
        private readonly mixed $payload = null,
        private readonly int $status = 200,
        array $headers = [],
    ) {
        foreach ($headers as $name => $value) {
            $this->setHeader($name, $value);
        }
    }

    /** Успешный ответ в едином формате: {"data": ...}. */
    public static function data(mixed $data, int $status = 200): self
    {
        return new self(['data' => $data], $status);
    }

    public static function noContent(): self
    {
        return new self(null, 204);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function setHeader(string $name, string $value): void
    {
        $this->headers[$name] = $value;
    }

    public function send(): void
    {
        http_response_code($this->status);
        header_remove('X-Powered-By');

        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }

        if ($this->status !== 204) {
            echo json_encode($this->payload, self::JSON_FLAGS);
        }
    }
}
