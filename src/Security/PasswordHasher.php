<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Хеширование паролей: Argon2id, если PHP собран с ним, иначе bcrypt.
 */
final class PasswordHasher
{
    private readonly string $algorithm;

    public function __construct()
    {
        $this->algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    }

    public function hash(#[\SensitiveParameter] string $password): string
    {
        return password_hash($password, $this->algorithm);
    }

    public function verify(#[\SensitiveParameter] string $password, string $hash): bool
    {
        if (password_get_info($hash)['algoName'] === 'bcrypt' && (strlen($password) > 72 || str_contains($password, "\0"))) {
            return false;
        }
        return password_verify($password, $hash);
    }
}
