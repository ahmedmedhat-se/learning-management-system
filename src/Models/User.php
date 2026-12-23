<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Security\Hash;

final class User extends Model
{
    protected const TABLE = 'users';

    public static function findByEmail(string $email): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        return $stmt->fetch() ?: null;
    }

    public static function create(array $data): int
    {
        $stmt = self::db()->prepare(
            'INSERT INTO users (name, email, password, role, created_at) VALUES (:name, :email, :password, :role, NOW())'
        );
        $stmt->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'] ?? 'student',
        ]);
        return (int) self::db()->lastInsertId();
    }

    public static function updateProfile(int $userId, string $name): bool
    {
        $stmt = self::db()->prepare(
            'UPDATE users SET name = :name, updated_at = NOW() WHERE id = :id'
        );
        return $stmt->execute(['name' => $name, 'id' => $userId]);
    }

    public static function updateAvatar(int $userId, ?string $filename): bool
    {
        $stmt = self::db()->prepare(
            'UPDATE users SET avatar = :avatar, updated_at = NOW() WHERE id = :id'
        );
        return $stmt->execute(['avatar' => $filename, 'id' => $userId]);
    }

    public static function avatarUrl(?string $filename): ?string
    {
        if ($filename === null || $filename === '') {
            return null;
        }
        return rtrim((string) \App\Core\App::config('app.url', ''), '/')
            . '/uploads/avatars/' . rawurlencode($filename);
    }
}