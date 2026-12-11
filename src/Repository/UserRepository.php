<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database\Database;
use App\Entity\User;
use App\Http\Exception\ValidationException;
use PDOException;

final class UserRepository
{
    private const COLUMNS = 'id, email, name, password_hash, session_version, created_at, updated_at';

    public function __construct(private readonly Database $db)
    {
    }

    public function findById(int $id): ?User
    {
        $row = $this->db->fetchOne('SELECT ' . self::COLUMNS . ' FROM users WHERE id = :id', ['id' => $id]);

        return $row === null ? null : User::fromRow($row);
    }

    public function findByEmail(string $email): ?User
    {
        $row = $this->db->fetchOne('SELECT ' . self::COLUMNS . ' FROM users WHERE email = :email', ['email' => $email]);

        return $row === null ? null : User::fromRow($row);
    }

    private function writeProfile(string $sql, array $parameters): void
    {
        try {
            $this->db->execute($sql, $parameters);
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) {
                throw new ValidationException(['email' => 'Этот email уже зарегистрирован']);
            }
            throw $error;
        }
    }

    public function create(string $email, string $name, string $passwordHash): User
    {
        $this->writeProfile(
            'INSERT INTO users (email, name, password_hash) VALUES (:email, :name, :hash)',
            ['email' => $email, 'name' => $name, 'hash' => $passwordHash],
        );

        return $this->findById($this->db->lastInsertId())
            ?? throw new \RuntimeException('Не удалось прочитать созданного пользователя');
    }

    public function updateProfile(int $id, ?string $name, ?string $email): void
    {
        $this->writeProfile(
            'UPDATE users SET name = COALESCE(:name, name), email = COALESCE(:email, email) WHERE id = :id',
            ['id' => $id, 'name' => $name, 'email' => $email],
        );
    }

    /** Меняет пароль и отзывает все существующие сессии пользователя. */
    public function updatePassword(int $id, string $oldHash, string $passwordHash): bool
    {
        return $this->db->execute(
            'UPDATE users SET password_hash = :hash, session_version = session_version + 1 WHERE id = :id AND BINARY password_hash = :old_hash',
            ['id' => $id, 'hash' => $passwordHash, 'old_hash' => $oldHash],
        ) === 1;
    }
}
