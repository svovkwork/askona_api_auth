<?php

declare(strict_types=1);

$env = static function (string $key, string $default = ''): string {
    $value = getenv($key);

    return $value === false ? $default : $value;
};

return [
    'debug' => $env('APP_DEBUG', '0') === '1',

    'db' => [
        'dsn' => sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $env('DB_HOST', '127.0.0.1'),
            $env('DB_PORT', '3306'),
            $env('DB_NAME', 'auth'),
        ),
        'user' => $env('DB_USER', 'auth'),
        'password' => $env('DB_PASSWORD', ''),
    ],

    'session' => [
        'name' => 'SESSID',
        // Включайте на HTTPS: cookie не будет уходить по открытому каналу.
        'secure' => $env('SESSION_SECURE', '0') === '1',
        'samesite' => 'Strict',
        // Сессия без активности дольше этого срока считается истёкшей.
        'idle_timeout' => 1800,
    ],

    // Защита форм: лимит отправок на IP (для гостя) или на пользователя.
    'forms' => [
        'register' => ['max_attempts' => 5,  'decay_seconds' => 3600],
        'login'    => ['max_attempts' => 10, 'decay_seconds' => 900],
        'profile'  => ['max_attempts' => 20, 'decay_seconds' => 900],
        'password' => ['max_attempts' => 5,  'decay_seconds' => 900],
    ],

    // Тайм-ловушка: человек не заполнит форму быстрее min и обычно не дольше max.
    'form_token' => [
        'min_seconds' => 2,
        'max_seconds' => 300,
    ],

    // Блокировка подбора пароля к конкретному email.
    'login_throttle' => [
        'max_attempts' => 5,
        'decay_seconds' => 900,
    ],
];
