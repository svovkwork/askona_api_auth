<?php

declare(strict_types=1);

namespace App\Database;

/**
 * Накатывает SQL-файлы из migrations/ по порядку имён.
 * Применённые миграции запоминаются в таблице migrations.
 */
final class Migrator
{
    public function __construct(
        private readonly Database $db,
        private readonly string $directory,
    ) {
    }

    /** @return list<string> имена применённых сейчас миграций */
    public function migrate(): array
    {
        $this->db->unprepared(
            'CREATE TABLE IF NOT EXISTS migrations (
                name VARCHAR(255) NOT NULL PRIMARY KEY,
                applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        );

        $applied = array_column($this->db->fetchAll('SELECT name FROM migrations'), 'name');

        $files = glob($this->directory . '/*.sql') ?: [];
        sort($files);

        $done = [];
        foreach ($files as $file) {
            $name = basename($file);
            if (in_array($name, $applied, true)) {
                continue;
            }

            foreach ($this->splitStatements((string) file_get_contents($file)) as $statement) {
                $this->db->unprepared($statement);
            }

            $this->db->execute('INSERT INTO migrations (name) VALUES (:name)', ['name' => $name]);
            $done[] = $name;
        }

        return $done;
    }

    /**
     * Разделитель запросов — «;» в конце строки.
     *
     * @return list<string>
     */
    private function splitStatements(string $sql): array
    {
        $statements = array_map('trim', preg_split('/;\s*$/m', $sql) ?: []);

        return array_values(array_filter($statements, static fn (string $s): bool => $s !== ''));
    }
}
