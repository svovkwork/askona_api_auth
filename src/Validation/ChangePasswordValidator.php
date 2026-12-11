<?php

declare(strict_types=1);

namespace App\Validation;

final class ChangePasswordValidator extends Validator
{
    protected function rules(array $input): array
    {
        $current = $this->string($input, 'current_password', trim: false);
        $new = $this->password($input, 'new_password');

        if ($current !== null && $new !== null && hash_equals($current, $new)) {
            $this->error('new_password', 'Новый пароль должен отличаться от текущего');
        }

        return ['current_password' => $current, 'new_password' => $new];
    }
}
