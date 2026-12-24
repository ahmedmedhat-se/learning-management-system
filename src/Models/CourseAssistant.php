<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class CourseAssistant extends Model
{
    protected const TABLE = 'course_assistants';

    public static function isAssistant(int $courseId, int $assistantId): bool
    {
        $stmt = self::db()->prepare(
            'SELECT 1 FROM course_assistants WHERE course_id = :course_id AND assistant_id = :assistant_id LIMIT 1'
        );
        $stmt->execute(['course_id' => $courseId, 'assistant_id' => $assistantId]);
        return (bool) $stmt->fetch();
    }

    public static function assign(int $courseId, int $assistantId, int $actorId): bool
    {
        if (self::isAssistant($courseId, $assistantId)) {
            return false;
        }
        $stmt = self::db()->prepare(
            'INSERT INTO course_assistants (course_id, assistant_id, assigned_by, created_at)
             VALUES (:course_id, :assistant_id, :assigned_by, NOW())'
        );
        return $stmt->execute([
            'course_id' => $courseId,
            'assistant_id' => $assistantId,
            'assigned_by' => $actorId,
        ]);
    }

    public static function remove(int $courseId, int $assistantId): bool
    {
        $stmt = self::db()->prepare(
            'DELETE FROM course_assistants WHERE course_id = :course_id AND assistant_id = :assistant_id'
        );
        return $stmt->execute(['course_id' => $courseId, 'assistant_id' => $assistantId]);
    }

    public static function coursesForAssistant(int $assistantId): array
    {
        $stmt = self::db()->prepare(
            'SELECT c.*, u.name AS instructor
             FROM course_assistants ca
             JOIN courses c ON c.id = ca.course_id
             JOIN users u ON u.id = c.instructor_id
             WHERE ca.assistant_id = :assistant_id
             ORDER BY ca.created_at DESC'
        );
        $stmt->execute(['assistant_id' => $assistantId]);
        return $stmt->fetchAll();
    }

    public static function assistantsForCourse(int $courseId): array
    {
        $stmt = self::db()->prepare(
            'SELECT ca.*, u.name AS assistant_name, u.email AS assistant_email
             FROM course_assistants ca
             JOIN users u ON u.id = ca.assistant_id
             WHERE ca.course_id = :course_id
             ORDER BY ca.created_at DESC'
        );
        $stmt->execute(['course_id' => $courseId]);
        return $stmt->fetchAll();
    }

    public static function allAssignments(): array
    {
        return self::db()->query(
            'SELECT ca.*, c.title AS course_title, c.status AS course_status,
                    u.name AS assistant_name, u.email AS assistant_email
             FROM course_assistants ca
             JOIN courses c ON c.id = ca.course_id
             JOIN users u ON u.id = ca.assistant_id
             ORDER BY ca.created_at DESC'
        )->fetchAll();
    }

    public static function assistantsAvailable(): array
    {
        return self::db()->query(
            'SELECT id, name, email FROM users
             WHERE role = "teacher_assistant" AND status = "active"
             ORDER BY name ASC'
        )->fetchAll();
    }
}