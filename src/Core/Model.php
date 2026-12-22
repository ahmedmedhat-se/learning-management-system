<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

abstract class Model
{
    protected static function db(): PDO
    {
        return Database::connection();
    }

    protected static function table(): string
    {
        return static::TABLE;
    }

    public static function find(int $id): ?array
    {
        $stmt = static::db()->prepare('SELECT * FROM ' . static::table() . ' WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function all(string $orderBy = 'id DESC'): array
    {
        return static::db()
            ->query('SELECT * FROM ' . static::table() . ' ORDER BY ' . $orderBy)
            ->fetchAll();
    }

    public static function delete(int $id): bool
    {
        $stmt = static::db()->prepare('DELETE FROM ' . static::table() . ' WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}