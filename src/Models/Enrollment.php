<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Enrollment extends Model
{
    protected const TABLE = 'enrollments';

    public static function exists(int $userId, int $courseId): bool
    {
        $stmt = self::db()->prepare('SELECT 1 FROM enrollments WHERE user_id = :user_id AND course_id = :course_id LIMIT 1');
        $stmt->execute(['user_id' => $userId, 'course_id' => $courseId]);
        return (bool) $stmt->fetch();
    }

    public static function findByUserAndCourse(int $userId, int $courseId): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM enrollments WHERE user_id = :user_id AND course_id = :course_id LIMIT 1');
        $stmt->execute(['user_id' => $userId, 'course_id' => $courseId]);
        return $stmt->fetch() ?: null;
    }

    public static function request(int $userId, int $courseId): bool
    {
        if (self::exists($userId, $courseId)) {
            return false;
        }
        $stmt = self::db()->prepare(
            'INSERT INTO enrollments (user_id, course_id, status, created_at) VALUES (:user_id, :course_id, :status, NOW())'
        );
        return $stmt->execute([
            'user_id' => $userId,
            'course_id' => $courseId,
            'status' => 'pending',
        ]);
    }

    public static function approve(int $enrollmentId, int $actorId): bool
    {
        $stmt = self::db()->prepare(
            'UPDATE enrollments SET status = :status, reviewed_by = :reviewer, reviewed_at = NOW() WHERE id = :id'
        );
        return $stmt->execute([
            'status' => 'approved',
            'reviewer' => $actorId,
            'id' => $enrollmentId,
        ]);
    }

    public static function reject(int $enrollmentId, int $actorId): bool
    {
        $stmt = self::db()->prepare(
            'UPDATE enrollments SET status = :status, reviewed_by = :reviewer, reviewed_at = NOW() WHERE id = :id'
        );
        return $stmt->execute([
            'status' => 'rejected',
            'reviewer' => $actorId,
            'id' => $enrollmentId,
        ]);
    }

    public static function approvedForUser(int $userId): array
    {
        $stmt = self::db()->prepare(
            'SELECT c.*, u.name AS instructor
             FROM enrollments e
             JOIN courses c ON c.id = e.course_id
             JOIN users u ON u.id = c.instructor_id
             WHERE e.user_id = :user_id AND e.status = "approved"
             ORDER BY e.created_at DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public static function allForUser(int $userId): array
    {
        $stmt = self::db()->prepare(
            'SELECT e.*, c.title AS course_title, c.instructor_id, u.name AS instructor
             FROM enrollments e
             JOIN courses c ON c.id = e.course_id
             JOIN users u ON u.id = c.instructor_id
             WHERE e.user_id = :user_id
             ORDER BY e.created_at DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public static function pendingForInstructor(int $instructorId): array
    {
        $stmt = self::db()->prepare(
            'SELECT e.*, c.title AS course_title, u.name AS student_name, u.email AS student_email
             FROM enrollments e
             JOIN courses c ON c.id = e.course_id
             JOIN users u ON u.id = e.user_id
             WHERE c.instructor_id = :instructor_id AND e.status = "pending"
             ORDER BY e.created_at DESC'
        );
        $stmt->execute(['instructor_id' => $instructorId]);
        return $stmt->fetchAll();
    }

    public static function pendingAll(): array
    {
        return self::db()->query(
            'SELECT e.*, c.title AS course_title, u.name AS student_name, u.email AS student_email
             FROM enrollments e
             JOIN courses c ON c.id = e.course_id
             JOIN users u ON u.id = e.user_id
             WHERE e.status = "pending"
             ORDER BY e.created_at DESC'
        )->fetchAll();
    }

    public static function forCourse(int $courseId): array
    {
        $stmt = self::db()->prepare(
            'SELECT e.*, u.name AS student_name, u.email AS student_email
             FROM enrollments e
             JOIN users u ON u.id = e.user_id
             WHERE e.course_id = :course_id
             ORDER BY e.created_at DESC'
        );
        $stmt->execute(['course_id' => $courseId]);
        return $stmt->fetchAll();
    }
}