<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Обёртка над нативной PHP-сессией с безопасными настройками cookie.
 * Сессия стартует лениво — при первом обращении.
 */
final class Session
{
    private const LAST_ACTIVITY = '_last_activity';

    /** @param array{name: string, secure: bool, samesite: string, idle_timeout: int} $config */
    public function __construct(private readonly array $config)
    {
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->start();

        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION[$key] = $value;
    }

    public function remove(string $key): void
    {
        $this->start();
        unset($_SESSION[$key]);
    }

    /** Новый идентификатор сессии — защита от фиксации сессии. */
    public function regenerate(): void
    {
        $this->start();
        $_SESSION = [self::LAST_ACTIVITY => time()];
        if (!session_regenerate_id(true)) {
            throw new \RuntimeException('Session rotation failed');
        }
    }

    public function destroy(): void
    {
        $this->start();
        $_SESSION = [];

        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'],
        ]);

        session_destroy();
    }

    private function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_start([
            'name' => $this->config['name'],
            'cookie_lifetime' => 0,
            'cookie_path' => '/',
            'cookie_secure' => $this->config['secure'],
            'cookie_httponly' => true,
            'cookie_samesite' => $this->config['samesite'],
            'use_strict_mode' => true,
            'use_only_cookies' => true,
            'use_trans_sid' => false,
            'gc_maxlifetime' => $this->config['idle_timeout'],
            'cache_limiter' => '',
        ]);

        $lastActivity = $_SESSION[self::LAST_ACTIVITY] ?? null;
        if (is_int($lastActivity) && time() - $lastActivity >= $this->config['idle_timeout']) {
            $_SESSION = [];
            session_regenerate_id(true);
        }

        $_SESSION[self::LAST_ACTIVITY] = time();
    }
}
