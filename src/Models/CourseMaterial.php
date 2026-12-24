<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\App;
use App\Core\Model;

final class CourseMaterial extends Model
{
    protected const TABLE = 'course_materials';

    public static function byCourse(int $courseId): array
    {
        $stmt = self::db()->prepare(
            'SELECT m.*, u.name AS uploader_name
             FROM course_materials m
             JOIN users u ON u.id = m.uploaded_by
             WHERE m.course_id = :course_id
             ORDER BY m.created_at DESC'
        );
        $stmt->execute(['course_id' => $courseId]);
        return $stmt->fetchAll();
    }

    public static function byCourseForEditor(int $courseId, int $uploaderId): array
    {
        $stmt = self::db()->prepare(
            'SELECT m.*, u.name AS uploader_name
             FROM course_materials m
             JOIN users u ON u.id = m.uploaded_by
             WHERE m.course_id = :course_id
             ORDER BY m.created_at DESC'
        );
        $stmt->execute(['course_id' => $courseId]);
        return $stmt->fetchAll();
    }

    public static function create(array $data): int
    {
        $stmt = self::db()->prepare(
            'INSERT INTO course_materials (course_id, uploaded_by, title, description, file_path, file_name, file_size, mime_type, created_at)
             VALUES (:course_id, :uploaded_by, :title, :description, :file_path, :file_name, :file_size, :mime_type, NOW())'
        );
        $stmt->execute([
            'course_id' => $data['course_id'],
            'uploaded_by' => $data['uploaded_by'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'file_path' => $data['file_path'],
            'file_name' => $data['file_name'],
            'file_size' => $data['file_size'],
            'mime_type' => $data['mime_type'],
        ]);
        return (int) self::db()->lastInsertId();
    }

    public static function updateMeta(int $id, string $title, ?string $description): bool
    {
        $stmt = self::db()->prepare(
            'UPDATE course_materials SET title = :title, description = :description WHERE id = :id'
        );
        return $stmt->execute([
            'title' => $title,
            'description' => $description,
            'id' => $id,
        ]);
    }

    public static function downloadUrl(string $filePath): string
    {
        return rtrim((string) App::config('app.url', ''), '/')
            . '/uploads/materials/' . rawurlencode($filePath);
    }

    public static function delete(int $id): bool
    {
        $material = self::find($id);
        if (!$material) {
            return false;
        }
        $path = App::basePath('public/uploads/materials/' . $material['file_path']);
        if (is_file($path)) {
            @unlink($path);
        }
        return parent::delete($id);
    }
}