<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Lesson extends Model
{
    protected const TABLE = 'lessons';

    public static function byCourse(int $courseId): array
    {
        $stmt = self::db()->prepare('SELECT * FROM lessons WHERE course_id = :course_id ORDER BY position ASC, id ASC');
        $stmt->execute(['course_id' => $courseId]);
        return $stmt->fetchAll();
    }

    public static function create(array $data): int
    {
        $stmt = self::db()->prepare(
            'INSERT INTO lessons (course_id, title, content, position, created_at) VALUES (:course_id, :title, :content, :position, NOW())'
        );
        $stmt->execute([
            'course_id' => $data['course_id'],
            'title' => $data['title'],
            'content' => $data['content'],
            'position' => $data['position'] ?? 0,
        ]);
        return (int) self::db()->lastInsertId();
    }
}