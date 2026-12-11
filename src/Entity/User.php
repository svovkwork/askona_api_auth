<?php

declare(strict_types=1);

namespace App\Entity;

final readonly class User
{
    public function __construct(
        public int $id,
        public string $email,
        public string $name,
        public string $passwordHash,
        public int $sessionVersion,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $updatedAt,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        $utc = new \DateTimeZone('UTC');

        return new self(
            (int) $row['id'],
            (string) $row['email'],
            (string) $row['name'],
            (string) $row['password_hash'],
            (int) $row['session_version'],
            new \DateTimeImmutable((string) $row['created_at'], $utc),
            new \DateTimeImmutable((string) $row['updated_at'], $utc),
        );
    }

    /**
     * Публичное представление — без хеша пароля и служебных полей.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'name' => $this->name,
            'created_at' => $this->createdAt->format(\DateTimeInterface::ATOM),
            'updated_at' => $this->updatedAt->format(\DateTimeInterface::ATOM),
        ];
    }
}
