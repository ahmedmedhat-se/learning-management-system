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

    public static function enroll(int $userId, int $courseId): bool
    {
        if (self::exists($userId, $courseId)) {
            return false;
        }
        $stmt = self::db()->prepare('INSERT INTO enrollments (user_id, course_id, created_at) VALUES (:user_id, :course_id, NOW())');
        return $stmt->execute(['user_id' => $userId, 'course_id' => $courseId]);
    }

    public static function forUser(int $userId): array
    {
        $stmt = self::db()->prepare(
            'SELECT c.*, u.name AS instructor FROM enrollments e JOIN courses c ON c.id = e.course_id JOIN users u ON u.id = c.instructor_id WHERE e.user_id = :user_id ORDER BY e.created_at DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }
}