<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Attempt extends Model
{
    protected const TABLE = 'quiz_attempts';

    public static function create(array $data): int
    {
        $stmt = self::db()->prepare(
            'INSERT INTO quiz_attempts (quiz_id, user_id, score, total, created_at) VALUES (:quiz_id, :user_id, :score, :total, NOW())'
        );
        $stmt->execute([
            'quiz_id' => $data['quiz_id'],
            'user_id' => $data['user_id'],
            'score' => $data['score'],
            'total' => $data['total'],
        ]);
        return (int) self::db()->lastInsertId();
    }

    public static function forUser(int $userId): array
    {
        $stmt = self::db()->prepare(
            'SELECT a.*, q.title AS quiz_title FROM quiz_attempts a JOIN quizzes q ON q.id = a.quiz_id WHERE a.user_id = :user_id ORDER BY a.created_at DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }
}