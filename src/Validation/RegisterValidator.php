<?php

declare(strict_types=1);

namespace App\Validation;

final class RegisterValidator extends Validator
{
    protected function rules(array $input): array
    {
        return [
            'email' => $this->email($input, 'email'),
            'name' => $this->name($input, 'name'),
            'password' => $this->password($input, 'password'),
        ];
    }
}
