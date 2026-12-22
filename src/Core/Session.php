<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(array $config): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name($config['session_name'] ?? 'lms_session');
        session_set_cookie_params([
            'lifetime' => $config['session_lifetime'] ?? 7200,
            'path' => '/',
            'secure' => $config['cookie_secure'] ?? false,
            'httponly' => $config['cookie_httponly'] ?? true,
            'samesite' => $config['cookie_samesite'] ?? 'Lax',
        ]);
        session_start();

        if (!isset($_SESSION['_regenerated'])) {
            session_regenerate_id(true);
            $_SESSION['_regenerated'] = time();
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }
}