<?php

declare(strict_types=1);

namespace App\Security;

use App\Database\Database;

/**
 * Счётчик попыток с фиксированным окном, хранится в БД.
 * Ключ — произвольная строка, например «login:user@example.com».
 */
final class RateLimiter
{
    public function __construct(private readonly Database $db)
    {
    }

    /** Засчитывает попытку; окно начинается с первой попытки. */
    public function hit(string $key, int $decaySeconds, int $limit = PHP_INT_MAX): bool
    {
        $now = time();

        // Атомарный upsert: если окно истекло — начинаем счёт заново.
        return $this->db->execute(
            'INSERT INTO rate_limits (bucket, hits, reset_at) VALUES (:bucket, 1, :reset_at)
             ON DUPLICATE KEY UPDATE
                hits = IF(reset_at <= :now_hits, 1, IF(hits < :limit, hits + 1, hits)),
                reset_at = IF(reset_at <= :now_reset, :new_reset_at, reset_at)',
            [
                'bucket' => $this->bucket($key),
                'limit' => $limit,
                'reset_at' => $now + $decaySeconds,
                'now_hits' => $now,
                'now_reset' => $now,
                'new_reset_at' => $now + $decaySeconds,
            ],
        ) > 0;
    }

    public function tooManyAttempts(string $key, int $maxAttempts): bool
    {
        return ($this->find($key)['hits'] ?? 0) >= $maxAttempts;
    }

    /** Через сколько секунд окно сбросится. */
    public function availableIn(string $key): int
    {
        $row = $this->find($key);

        return $row === null ? 0 : max(0, $row['reset_at'] - time());
    }

    public function clear(string $key): void
    {
        $this->db->execute('DELETE FROM rate_limits WHERE bucket = :bucket', ['bucket' => $this->bucket($key)]);
    }

    /** @return array{hits: int, reset_at: int}|null */
    private function find(string $key): ?array
    {
        $row = $this->db->fetchOne(
            'SELECT hits, reset_at FROM rate_limits WHERE bucket = :bucket AND reset_at > :now',
            ['bucket' => $this->bucket($key), 'now' => time()],
        );

        return $row === null ? null : ['hits' => (int) $row['hits'], 'reset_at' => (int) $row['reset_at']];
    }

    private function bucket(string $key): string
    {
        return hash('sha256', $key);
    }
}
