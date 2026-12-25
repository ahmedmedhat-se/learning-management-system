<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\CourseStatus;
use App\Core\Model;

final class Course extends Model
{
    protected const TABLE = 'courses';

    public static function published(): array
    {
        return self::db()
            ->query(
                'SELECT c.*, u.name AS instructor
                 FROM courses c
                 JOIN users u ON u.id = c.instructor_id
                 WHERE c.published = 1 AND c.status = "approved"
                 ORDER BY c.created_at DESC'
            )
            ->fetchAll();
    }

    public static function findWithInstructor(int $id): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT c.*, u.name AS instructor
             FROM courses c
             JOIN users u ON u.id = c.instructor_id
             WHERE c.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function byInstructor(int $instructorId): array
    {
        $stmt = self::db()->prepare(
            'SELECT * FROM courses WHERE instructor_id = :id ORDER BY created_at DESC'
        );
        $stmt->execute(['id' => $instructorId]);
        return $stmt->fetchAll();
    }

    public static function allForAdmin(string $status = ''): array
    {
        if ($status !== '' && CourseStatus::is($status)) {
            $stmt = self::db()->prepare(
                'SELECT c.*, u.name AS instructor, u.email AS instructor_email
                 FROM courses c
                 JOIN users u ON u.id = c.instructor_id
                 WHERE c.status = :status
                 ORDER BY c.created_at DESC'
            );
            $stmt->execute(['status' => $status]);
            return $stmt->fetchAll();
        }

        return self::db()
            ->query(
                'SELECT c.*, u.name AS instructor, u.email AS instructor_email
                 FROM courses c
                 JOIN users u ON u.id = c.instructor_id
                 ORDER BY c.created_at DESC'
            )
            ->fetchAll();
    }

    public static function create(array $data): int
    {
        $stmt = self::db()->prepare(
            'INSERT INTO courses (title, description, instructor_id, status, published, created_at)
             VALUES (:title, :description, :instructor_id, :status, 0, NOW())'
        );
        $stmt->execute([
            'title' => $data['title'],
            'description' => $data['description'],
            'instructor_id' => $data['instructor_id'],
            'status' => CourseStatus::PENDING,
        ]);
        return (int) self::db()->lastInsertId();
    }

    public static function approve(int $courseId, int $actorId): bool
    {
        $stmt = self::db()->prepare(
            'UPDATE courses SET status = :status, reviewed_by = :reviewer, reviewed_at = NOW() WHERE id = :id'
        );
        return $stmt->execute([
            'status' => CourseStatus::APPROVED,
            'reviewer' => $actorId,
            'id' => $courseId,
        ]);
    }

    public static function reject(int $courseId, int $actorId): bool
    {
        $stmt = self::db()->prepare(
            'UPDATE courses SET status = :status, published = 0, reviewed_by = :reviewer, reviewed_at = NOW() WHERE id = :id'
        );
        return $stmt->execute([
            'status' => CourseStatus::REJECTED,
            'reviewer' => $actorId,
            'id' => $courseId,
        ]);
    }

    public static function setPublished(int $courseId, int $published, int $actorId): bool
    {
        $course = self::find($courseId);
        if (!$course) {
            return false;
        }

        if ((int) $published === 1 && $course['status'] !== CourseStatus::APPROVED) {
            return false;
        }

        $stmt = self::db()->prepare('UPDATE courses SET published = :published WHERE id = :id');
        return $stmt->execute(['published' => $published ? 1 : 0, 'id' => $courseId]);
    }

    public static function allForAdminPaginated(string $status, int $limit, int $offset): array
    {
        if ($status !== '' && CourseStatus::is($status)) {
            $stmt = self::db()->prepare(
                'SELECT c.*, u.name AS instructor, u.email AS instructor_email
             FROM courses c
             JOIN users u ON u.id = c.instructor_id
             WHERE c.status = :status
             ORDER BY c.created_at DESC
             LIMIT :limit OFFSET :offset'
            );
            $stmt->bindValue(':status', $status);
        } else {
            $stmt = self::db()->prepare(
                'SELECT c.*, u.name AS instructor, u.email AS instructor_email
             FROM courses c
             JOIN users u ON u.id = c.instructor_id
             ORDER BY c.created_at DESC
             LIMIT :limit OFFSET :offset'
            );
        }
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function countForAdmin(string $status = ''): int
    {
        if ($status !== '' && CourseStatus::is($status)) {
            $stmt = self::db()->prepare('SELECT COUNT(*) FROM courses WHERE status = :status');
            $stmt->execute(['status' => $status]);
            return (int) $stmt->fetchColumn();
        }
        return (int) self::db()->query('SELECT COUNT(*) FROM courses')->fetchColumn();
    }
}
