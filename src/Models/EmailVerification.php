<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class EmailVerification extends Model
{
    protected const TABLE = 'email_verifications';

    public static function createFor(int $userId, int $ttlHours = 24): string
    {
        self::invalidateFor($userId);

        $token = bin2hex(random_bytes(32));

        $stmt = self::db()->prepare(
            'INSERT INTO email_verifications (user_id, token, expires_at, created_at)
             VALUES (:user_id, :token, DATE_ADD(NOW(), INTERVAL :ttl HOUR), NOW())'
        );
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':token', $token);
        $stmt->bindValue(':ttl', $ttlHours, \PDO::PARAM_INT);
        $stmt->execute();

        return $token;
    }

    public static function findByToken(string $token): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT * FROM email_verifications WHERE token = :token LIMIT 1'
        );
        $stmt->execute(['token' => $token]);
        return $stmt->fetch() ?: null;
    }

    public static function isUsable(?array $verification): bool
    {
        if (!$verification) {
            return false;
        }
        if (!empty($verification['used_at'])) {
            return false;
        }
        return strtotime((string) $verification['expires_at']) > time();
    }

    public static function markUsed(int $id): bool
    {
        $stmt = self::db()->prepare('UPDATE email_verifications SET used_at = NOW() WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public static function invalidateFor(int $userId): void
    {
        $stmt = self::db()->prepare(
            'DELETE FROM email_verifications WHERE user_id = :user_id AND used_at IS NULL'
        );
        $stmt->execute(['user_id' => $userId]);
    }

    public static function latestFor(int $userId): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT * FROM email_verifications WHERE user_id = :user_id ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetch() ?: null;
    }

    public static function pruneExpired(): void
    {
        self::db()->exec('DELETE FROM email_verifications WHERE expires_at < DATE_SUB(NOW(), INTERVAL 7 DAY)');
    }
}