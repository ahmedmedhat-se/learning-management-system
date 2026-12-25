<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\App;
use App\Core\Model;
use App\Core\Role;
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
            'INSERT INTO users (name, email, password, role, status, created_at)
             VALUES (:name, :email, :password, :role, :status, NOW())'
        );
        $stmt->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => Role::STUDENT,
            'status' => Role::STATUS_PENDING,
        ]);
        return (int) self::db()->lastInsertId();
    }

    public static function requestNameChange(int $userId, string $newName): bool
    {
        $stmt = self::db()->prepare(
            'UPDATE users SET pending_name = :pending_name, updated_at = NOW() WHERE id = :id'
        );
        return $stmt->execute([
            'pending_name' => $newName,
            'id' => $userId,
        ]);
    }

    public static function approveNameChange(int $userId, int $approverId): bool
    {
        $user = self::find($userId);
        if (!$user || empty($user['pending_name'])) {
            return false;
        }

        $newName = (string) $user['pending_name'];

        $stmt = self::db()->prepare(
            'UPDATE users SET name = :name, pending_name = NULL, updated_at = NOW() WHERE id = :id'
        );
        $ok = $stmt->execute(['name' => $newName, 'id' => $userId]);

        if ($ok) {
            self::audit(
                $userId,
                $approverId,
                $user['role'],
                $user['role'],
                $user['status'],
                $user['status']
            );
        }
        return $ok;
    }

    public static function rejectNameChange(int $userId, int $approverId): bool
    {
        $user = self::find($userId);
        if (!$user || empty($user['pending_name'])) {
            return false;
        }

        $stmt = self::db()->prepare(
            'UPDATE users SET pending_name = NULL, updated_at = NOW() WHERE id = :id'
        );
        return $stmt->execute(['id' => $userId]);
    }

    public static function updateAvatar(int $userId, ?string $filename): bool
    {
        $stmt = self::db()->prepare('UPDATE users SET avatar = :avatar, updated_at = NOW() WHERE id = :id');
        return $stmt->execute(['avatar' => $filename, 'id' => $userId]);
    }

    public static function avatarUrl(?string $filename): ?string
    {
        if ($filename === null || $filename === '') {
            return null;
        }
        return rtrim((string) App::config('app.url', ''), '/')
            . '/uploads/avatars/' . rawurlencode($filename);
    }

    public static function allWithStatus(string $status = ''): array
    {
        if ($status !== '') {
            $stmt = self::db()->prepare('SELECT * FROM users WHERE status = :status ORDER BY created_at DESC');
            $stmt->execute(['status' => $status]);
            return $stmt->fetchAll();
        }
        return self::db()->query('SELECT * FROM users ORDER BY created_at DESC')->fetchAll();
    }

    public static function approve(int $userId, string $role, int $approverId): bool
    {
        if (!Role::is($role)) {
            return false;
        }

        $user = self::find($userId);
        if (!$user) {
            return false;
        }

        $stmt = self::db()->prepare(
            'UPDATE users SET role = :role, status = :status, approved_by = :approver, approved_at = NOW(), updated_at = NOW() WHERE id = :id'
        );
        $ok = $stmt->execute([
            'role' => $role,
            'status' => Role::STATUS_ACTIVE,
            'approver' => $approverId,
            'id' => $userId,
        ]);

        if ($ok) {
            self::audit($userId, $approverId, $user['role'], $role, $user['status'], Role::STATUS_ACTIVE);
        }
        return $ok;
    }

    public static function changeRole(int $userId, string $role, int $actorId): bool
    {
        if (!Role::is($role)) {
            return false;
        }

        $user = self::find($userId);
        if (!$user) {
            return false;
        }

        $stmt = self::db()->prepare('UPDATE users SET role = :role, updated_at = NOW() WHERE id = :id');
        $ok = $stmt->execute(['role' => $role, 'id' => $userId]);

        if ($ok && $user['role'] !== $role) {
            self::audit($userId, $actorId, $user['role'], $role, $user['status'], $user['status']);
        }
        return $ok;
    }

    public static function setStatus(int $userId, string $status, int $actorId): bool
    {
        if (!in_array($status, Role::ALL_STATUSES, true)) {
            return false;
        }

        $user = self::find($userId);
        if (!$user) {
            return false;
        }

        $stmt = self::db()->prepare('UPDATE users SET status = :status, updated_at = NOW() WHERE id = :id');
        $ok = $stmt->execute(['status' => $status, 'id' => $userId]);

        if ($ok && $user['status'] !== $status) {
            self::audit($userId, $actorId, $user['role'], $user['role'], $user['status'], $status);
        }
        return $ok;
    }

    public static function audit(int $userId, int $changedBy, ?string $oldRole, string $newRole, ?string $oldStatus, string $newStatus): void
    {
        $stmt = self::db()->prepare(
            'INSERT INTO role_audit (user_id, changed_by, old_role, new_role, old_status, new_status, created_at)
             VALUES (:user_id, :changed_by, :old_role, :new_role, :old_status, :new_status, NOW())'
        );
        $stmt->execute([
            'user_id' => $userId,
            'changed_by' => $changedBy,
            'old_role' => $oldRole,
            'new_role' => $newRole,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
        ]);
    }

    public static function auditForUser(int $userId): array
    {
        $stmt = self::db()->prepare(
            'SELECT a.*, u.name AS changed_by_name
             FROM role_audit a
             JOIN users u ON u.id = a.changed_by
             WHERE a.user_id = :user_id
             ORDER BY a.created_at DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public static function allWithStatusPaginated(string $status, int $limit, int $offset): array
    {
        if ($status !== '') {
            $stmt = self::db()->prepare(
                'SELECT * FROM users WHERE status = :status ORDER BY created_at DESC LIMIT :limit OFFSET :offset'
            );
            $stmt->bindValue(':status', $status);
        } else {
            $stmt = self::db()->prepare(
                'SELECT * FROM users ORDER BY created_at DESC LIMIT :limit OFFSET :offset'
            );
        }
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function countWithStatus(string $status): int
    {
        if ($status !== '') {
            $stmt = self::db()->prepare('SELECT COUNT(*) FROM users WHERE status = :status');
            $stmt->execute(['status' => $status]);
            return (int) $stmt->fetchColumn();
        }
        return (int) self::db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }
}