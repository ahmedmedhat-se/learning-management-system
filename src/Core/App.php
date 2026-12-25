<?php
declare(strict_types=1);

namespace App\Core;

final class App
{
    private static array $config = [];
    private static string $basePath = '';

    public static function boot(string $basePath, array $config): void
    {
        self::$basePath = rtrim($basePath, '/');
        self::$config = $config;

        date_default_timezone_set($config['app']['timezone'] ?? 'UTC');
        error_reporting(E_ALL);
        ini_set('display_errors', ($config['app']['debug'] ?? false) ? '1' : '0');
        ini_set('log_errors', '1');
        ini_set('error_log', self::$basePath . '/storage/logs/error.log');

        Session::start($config['security']);
        self::sendSecurityHeaders();
        self::registerErrorHandlers();
    }

    public static function basePath(string $path = ''): string
    {
        return self::$basePath . ($path ? '/' . ltrim($path, '/') : '');
    }

    public static function config(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value = self::$config;
        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    public static function url(string $path): string
    {
        $base = rtrim((string) self::config('app.url', ''), '/');

        if ($path === '' || $path === '/') {
            return $base . '/index.php?route=' . rawurlencode('/');
        }

        $parts = explode('?', $path, 2);
        $routePath = '/' . ltrim($parts[0], '/');
        $queryString = $parts[1] ?? '';

        $url = $base . '/index.php?route=' . rawurlencode($routePath);

        if ($queryString !== '') {
            $url .= '&' . $queryString;
        }

        return $url;
    }

    private static function sendSecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' https://cdn.jsdelivr.net",
            "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net",
            "img-src 'self' data:",
            "connect-src 'self'",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self'",
        ]);
        header('Content-Security-Policy: ' . $csp);
    }

    private static function registerErrorHandlers(): void
    {
        set_exception_handler(function (\Throwable $e): void {
            error_log((string) $e);
            http_response_code(500);
            if (self::config('app.debug')) {
                echo '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
            } else {
                echo 'An unexpected error occurred.';
            }
        });

        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
    }
}