<?php

declare(strict_types=1);

namespace App\Validation;

/**
 * Частичное обновление: проверяем только переданные поля.
 */
final class UpdateProfileValidator extends Validator
{
    protected function rules(array $input): array
    {
        $hasName = array_key_exists('name', $input);
        $hasEmail = array_key_exists('email', $input);

        if (!$hasName && !$hasEmail) {
            $this->error('name', 'Передайте хотя бы одно поле: name или email');
        }

        return [
            'name' => $hasName ? $this->name($input, 'name') : null,
            'email' => $hasEmail ? $this->email($input, 'email') : null,
            'current_password' => $this->string($input, 'current_password', required: false, trim: false),
        ];
    }
}
