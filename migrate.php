<?php

declare(strict_types=1);

use App\Database\Migrator;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$container = require __DIR__ . '/bootstrap.php';

$applied = $container->get(Migrator::class)->migrate();

echo $applied === []
    ? "Новых миграций нет.\n"
    : 'Применены: ' . implode(', ', $applied) . "\n";
