<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class LoginAttempt extends Model
{
    protected const TABLE = 'login_attempts';

    public static function record(string $email, string $ip, bool $success, string $kind = 'login'): void
    {
        $stmt = self::db()->prepare(
            'INSERT INTO login_attempts (email, ip, kind, success, attempted_at)
             VALUES (:email, :ip, :kind, :success, NOW())'
        );
        $stmt->execute([
            'email' => strtolower($email),
            'ip' => $ip,
            'kind' => $kind,
            'success' => $success ? 1 : 0,
        ]);
    }

    public static function recordRegistration(string $email, string $ip): void
    {
        self::record($email, $ip, false, 'register');
    }

    public static function recentRegistrations(string $ip, int $windowSeconds): int
    {
        $stmt = self::db()->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE kind = "register"
               AND attempted_at >= DATE_SUB(NOW(), INTERVAL :window SECOND)
               AND ip = :ip'
        );
        $stmt->bindValue(':window', $windowSeconds, \PDO::PARAM_INT);
        $stmt->bindValue(':ip', $ip);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public static function recentFailures(string $email, string $ip, int $windowSeconds): int
    {
        $stmt = self::db()->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE kind = "login"
               AND success = 0
               AND attempted_at >= DATE_SUB(NOW(), INTERVAL :window SECOND)
               AND (email = :email OR ip = :ip)'
        );
        $stmt->bindValue(':window', $windowSeconds, \PDO::PARAM_INT);
        $stmt->bindValue(':email', strtolower($email));
        $stmt->bindValue(':ip', $ip);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public static function lastFailureAt(string $email, string $ip): ?string
    {
        $stmt = self::db()->prepare(
            'SELECT MAX(attempted_at) FROM login_attempts
             WHERE kind = "login" AND success = 0 AND (email = :email OR ip = :ip)'
        );
        $stmt->execute(['email' => strtolower($email), 'ip' => $ip]);
        $row = $stmt->fetchColumn();
        return $row ?: null;
    }

    public static function clearSuccessful(string $email, string $ip): void
    {
        $stmt = self::db()->prepare(
            'DELETE FROM login_attempts WHERE kind = "login" AND success = 0 AND (email = :email OR ip = :ip)'
        );
        $stmt->execute(['email' => strtolower($email), 'ip' => $ip]);
    }

    public static function pruneOlderThan(int $days): void
    {
        $stmt = self::db()->prepare(
            'DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL :days DAY)'
        );
        $stmt->bindValue(':days', $days, \PDO::PARAM_INT);
        $stmt->execute();
    }
}