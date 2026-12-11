<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Http\Exception\HttpException;
use App\Http\Session;
use App\Repository\UserRepository;
use App\Security\PasswordHasher;
use App\Security\RateLimiter;

/**
 * Регистрация, вход, выход и текущий пользователь сессии.
 */
final class AuthService
{
    private const SESSION_USER_ID = 'user_id';
    private const SESSION_VERSION = 'session_version';

    private ?User $user = null;
    private bool $resolved = false;

    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordHasher $hasher,
        private readonly Session $session,
        private readonly RateLimiter $limiter,
        private readonly int $maxLoginAttempts,
        private readonly int $loginDecaySeconds,
    ) {
    }

    public function register(string $email, string $name, #[\SensitiveParameter] string $password): User
    {
        $user = $this->users->create($email, $name, $this->hasher->hash($password));
        $this->startSession($user);

        return $user;
    }

    public function login(string $email, #[\SensitiveParameter] string $password): User
    {
        $throttleKey = 'login:' . $email;

        if ($this->limiter->tooManyAttempts($throttleKey, $this->maxLoginAttempts)) {
            throw HttpException::tooManyRequests(
                $this->limiter->availableIn($throttleKey),
                'Слишком много неудачных попыток входа, попробуйте позже',
            );
        }

        $user = $this->users->findByEmail($email);

        if ($user === null) {
            // Тратим столько же времени, сколько на проверку пароля:
            // по времени ответа нельзя понять, существует ли email.
            $this->hasher->hash('dummy-password');
        }

        if ($user === null || !$this->hasher->verify($password, $user->passwordHash)) {
            $this->limiter->hit($throttleKey, $this->loginDecaySeconds);

            // Одинаковое сообщение для «нет такого email» и «неверный пароль».
            throw HttpException::unauthorized('Неверный email или пароль');
        }

        $this->limiter->clear($throttleKey);
        $this->startSession($user);

        return $user;
    }

    public function logout(): void
    {
        $this->session->destroy();
        $this->user = null;
        $this->resolved = true;
    }

    public function currentUser(): ?User
    {
        if ($this->resolved) {
            return $this->user;
        }
        $this->resolved = true;

        $id = $this->session->get(self::SESSION_USER_ID);
        if (!is_int($id)) {
            return null;
        }

        $user = $this->users->findById($id);

        // Пароль сменили в другой сессии — эта больше не действительна.
        if ($user === null || $user->sessionVersion !== $this->session->get(self::SESSION_VERSION)) {
            $this->session->remove(self::SESSION_USER_ID);
            $this->session->remove(self::SESSION_VERSION);

            return null;
        }

        return $this->user = $user;
    }

    /** Перечитывает пользователя и обновляет сессию (например, после смены пароля). */
    public function refreshSession(int $userId): void
    {
        $user = $this->users->findById($userId)
            ?? throw new \RuntimeException('Пользователь не найден');

        $this->startSession($user);
    }

    private function startSession(User $user): void
    {
        $this->session->regenerate();
        $this->session->set(self::SESSION_USER_ID, $user->id);
        $this->session->set(self::SESSION_VERSION, $user->sessionVersion);

        $this->user = $user;
        $this->resolved = true;
    }
}
