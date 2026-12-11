<?php

declare(strict_types=1);

namespace App\Http\Exception;

final class ValidationException extends HttpException
{
    /** @param array<string, string> $errors поле → сообщение */
    public function __construct(private readonly array $errors)
    {
        parent::__construct(422, 'Проверьте введённые данные');
    }

    public function payload(): array
    {
        return parent::payload() + ['fields' => $this->errors];
    }
}
