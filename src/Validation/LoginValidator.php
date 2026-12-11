<?php

declare(strict_types=1);

namespace App\Validation;

final class LoginValidator extends Validator
{
    protected function rules(array $input): array
    {
        return [
            'email' => $this->email($input, 'email'),
            // Сложность здесь не проверяем: она могла быть другой на момент регистрации.
            'password' => $this->string($input, 'password', trim: false),
        ];
    }
}
