<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Http\Exception\ValidationException;
use App\Repository\UserRepository;
use App\Security\PasswordHasher;

final class ProfileService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordHasher $hasher,
        private readonly AuthService $auth,
    ) {
    }

    /** Смена email требует текущий пароль: украденная сессия не должна позволять угнать аккаунт. */
    public function updateProfile(
        User $user,
        ?string $name,
        ?string $email,
        #[\SensitiveParameter] ?string $currentPassword,
    ): User {
        if ($email !== null && $email !== $user->email) {
            if ($currentPassword === null || !$this->hasher->verify($currentPassword, $user->passwordHash)) {
                throw new ValidationException(['current_password' => 'Для смены email укажите верный текущий пароль']);
            }

        }

        $this->users->updateProfile($user->id, $name, $email === $user->email ? null : $email);

        return $this->users->findById($user->id)
            ?? throw new \RuntimeException('Пользователь не найден');
    }

    public function changePassword(
        User $user,
        #[\SensitiveParameter] string $currentPassword,
        #[\SensitiveParameter] string $newPassword,
    ): void {
        if (!$this->hasher->verify($currentPassword, $user->passwordHash)) {
            throw new ValidationException(['current_password' => 'Неверный текущий пароль']);
        }

        // Остальные сессии отзываются, текущая продолжает работать с новым ID.
        if (!$this->users->updatePassword($user->id, $user->passwordHash, $this->hasher->hash($newPassword))) {
            throw new ValidationException(['current_password' => 'Пароль уже изменился. Войдите заново.']);
        }
        $this->auth->refreshSession($user->id);
    }
}
