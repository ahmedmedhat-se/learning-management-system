<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class ApprovalRequest extends Model
{
    protected const TABLE = 'approval_requests';

    public const ACTION_ENROLLMENT = 'enrollment';
    public const ACTION_COURSE_CREATE = 'course_create';
    public const ACTION_COURSE_EDIT = 'course_edit';
    public const ACTION_LESSON_CREATE = 'lesson_create';
    public const ACTION_QUIZ_CREATE = 'quiz_create';
    public const ACTION_MATERIAL_UPLOAD = 'material_upload';
    public const ACTION_NAME_CHANGE = 'name_change';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const ALL_ACTIONS = [
        self::ACTION_ENROLLMENT,
        self::ACTION_COURSE_CREATE,
        self::ACTION_COURSE_EDIT,
        self::ACTION_LESSON_CREATE,
        self::ACTION_QUIZ_CREATE,
        self::ACTION_MATERIAL_UPLOAD,
        self::ACTION_NAME_CHANGE,
    ];

    public static function create(string $actionType, int $entityId, int $actorId, array $payload = []): int
    {
        $stmt = self::db()->prepare(
            'INSERT INTO approval_requests (action_type, entity_id, actor_id, payload, status, created_at)
             VALUES (:type, :entity, :actor, :payload, :status, NOW())'
        );
        $stmt->execute([
            'type' => $actionType,
            'entity' => $entityId,
            'actor' => $actorId,
            'payload' => !empty($payload) ? json_encode($payload) : null,
            'status' => self::STATUS_PENDING,
        ]);
        return (int) self::db()->lastInsertId();
    }

    public static function pending(string $actionType = ''): array
    {
        if ($actionType !== '' && in_array($actionType, self::ALL_ACTIONS, true)) {
            $stmt = self::db()->prepare(
                'SELECT a.*, u.name AS actor_name, u.email AS actor_email, u.role AS actor_role
                 FROM approval_requests a
                 JOIN users u ON u.id = a.actor_id
                 WHERE a.status = "pending" AND a.action_type = :type
                 ORDER BY a.created_at DESC'
            );
            $stmt->execute(['type' => $actionType]);
            return $stmt->fetchAll();
        }

        return self::db()->query(
            'SELECT a.*, u.name AS actor_name, u.email AS actor_email, u.role AS actor_role
             FROM approval_requests a
             JOIN users u ON u.id = a.actor_id
             WHERE a.status = "pending"
             ORDER BY a.created_at DESC'
        )->fetchAll();
    }

    public static function pendingCount(): int
    {
        return (int) self::db()->query(
            'SELECT COUNT(*) FROM approval_requests WHERE status = "pending"'
        )->fetchColumn();
    }

    public static function pendingCountByType(): array
    {
        $rows = self::db()->query(
            'SELECT action_type, COUNT(*) AS cnt FROM approval_requests WHERE status = "pending" GROUP BY action_type'
        )->fetchAll();

        $counts = array_fill_keys(self::ALL_ACTIONS, 0);
        foreach ($rows as $row) {
            $counts[$row['action_type']] = (int) $row['cnt'];
        }
        return $counts;
    }

    public static function findPending(int $id): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT * FROM approval_requests WHERE id = :id AND status = "pending" LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function markApproved(int $id, int $actorId): bool
    {
        $stmt = self::db()->prepare(
            'UPDATE approval_requests SET status = :status, reviewed_by = :reviewer, reviewed_at = NOW() WHERE id = :id'
        );
        return $stmt->execute([
            'status' => self::STATUS_APPROVED,
            'reviewer' => $actorId,
            'id' => $id,
        ]);
    }

    public static function markRejected(int $id, int $actorId): bool
    {
        $stmt = self::db()->prepare(
            'UPDATE approval_requests SET status = :status, reviewed_by = :reviewer, reviewed_at = NOW() WHERE id = :id'
        );
        return $stmt->execute([
            'status' => self::STATUS_REJECTED,
            'reviewer' => $actorId,
            'id' => $id,
        ]);
    }

    public static function recentDecided(int $limit = 50): array
    {
        $stmt = self::db()->prepare(
            'SELECT a.*, u.name AS actor_name, r.name AS reviewer_name
             FROM approval_requests a
             JOIN users u ON u.id = a.actor_id
             LEFT JOIN users r ON r.id = a.reviewed_by
             WHERE a.status IN ("approved", "rejected")
             ORDER BY a.reviewed_at DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function describe(array $request): string
    {
        $type = $request['action_type'] ?? '';
        $payload = !empty($request['payload']) ? json_decode((string) $request['payload'], true) : [];

        return match ($type) {
            self::ACTION_ENROLLMENT => 'Enrollment request for ' . ($payload['course_title'] ?? 'a course'),
            self::ACTION_COURSE_CREATE => 'Create course: ' . ($payload['title'] ?? ''),
            self::ACTION_COURSE_EDIT => 'Edit course: ' . ($payload['title'] ?? ''),
            self::ACTION_LESSON_CREATE => 'New lesson: ' . ($payload['title'] ?? '') . ' in ' . ($payload['course_title'] ?? 'a course'),
            self::ACTION_QUIZ_CREATE => 'New quiz: ' . ($payload['title'] ?? '') . ' in ' . ($payload['course_title'] ?? 'a course'),
            self::ACTION_MATERIAL_UPLOAD => 'Upload material: ' . ($payload['title'] ?? '') . ' to ' . ($payload['course_title'] ?? 'a course'),
            self::ACTION_NAME_CHANGE => 'Name change to: ' . ($payload['new_name'] ?? ''),
            default => ucfirst($type),
        };
    }
}