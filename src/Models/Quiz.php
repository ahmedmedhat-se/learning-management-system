<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Quiz extends Model
{
    protected const TABLE = 'quizzes';

    public static function byCourse(int $courseId): array
    {
        $stmt = self::db()->prepare('SELECT * FROM quizzes WHERE course_id = :course_id ORDER BY id ASC');
        $stmt->execute(['course_id' => $courseId]);
        return $stmt->fetchAll();
    }

    public static function questions(int $quizId): array
    {
        $stmt = self::db()->prepare('SELECT * FROM quiz_questions WHERE quiz_id = :quiz_id ORDER BY id ASC');
        $stmt->execute(['quiz_id' => $quizId]);
        return $stmt->fetchAll();
    }

    public static function create(array $data): int
    {
        $stmt = self::db()->prepare(
            'INSERT INTO quizzes (course_id, title, description, created_at) VALUES (:course_id, :title, :description, NOW())'
        );
        $stmt->execute([
            'course_id' => $data['course_id'],
            'title' => $data['title'],
            'description' => $data['description'],
        ]);
        return (int) self::db()->lastInsertId();
    }

    public static function addQuestion(int $quizId, array $data): int
    {
        $stmt = self::db()->prepare(
            'INSERT INTO quiz_questions (quiz_id, question, option_a, option_b, option_c, option_d, correct_option) VALUES (:quiz_id, :question, :option_a, :option_b, :option_c, :option_d, :correct_option)'
        );
        $stmt->execute([
            'quiz_id' => $quizId,
            'question' => $data['question'],
            'option_a' => $data['option_a'],
            'option_b' => $data['option_b'],
            'option_c' => $data['option_c'],
            'option_d' => $data['option_d'],
            'correct_option' => $data['correct_option'],
        ]);
        return (int) self::db()->lastInsertId();
    }
}