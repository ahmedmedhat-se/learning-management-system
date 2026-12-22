<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Course extends Model
{
    protected const TABLE = 'courses';

    public static function published(): array
    {
        return self::db()
            ->query('SELECT c.*, u.name AS instructor FROM courses c JOIN users u ON u.id = c.instructor_id WHERE c.published = 1 ORDER BY c.created_at DESC')
            ->fetchAll();
    }

    public static function findWithInstructor(int $id): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT c.*, u.name AS instructor FROM courses c JOIN users u ON u.id = c.instructor_id WHERE c.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function byInstructor(int $instructorId): array
    {
        $stmt = self::db()->prepare('SELECT * FROM courses WHERE instructor_id = :id ORDER BY created_at DESC');
        $stmt->execute(['id' => $instructorId]);
        return $stmt->fetchAll();
    }

    public static function create(array $data): int
    {
        $stmt = self::db()->prepare(
            'INSERT INTO courses (title, description, instructor_id, published, created_at) VALUES (:title, :description, :instructor_id, :published, NOW())'
        );
        $stmt->execute([
            'title' => $data['title'],
            'description' => $data['description'],
            'instructor_id' => $data['instructor_id'],
            'published' => $data['published'] ?? 0,
        ]);
        return (int) self::db()->lastInsertId();
    }

    public static function updateCourse(int $id, array $data): bool
    {
        $stmt = self::db()->prepare(
            'UPDATE courses SET title = :title, description = :description, published = :published WHERE id = :id'
        );
        return $stmt->execute([
            'title' => $data['title'],
            'description' => $data['description'],
            'published' => $data['published'],
            'id' => $id,
        ]);
    }
}