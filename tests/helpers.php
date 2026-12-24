<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\CourseStatus;
use App\Core\Database;
use App\Core\Role;
use App\Models\Course;
use App\Models\User;

if (!defined('LMS_TESTS_BOOTED')) {
    require dirname(__DIR__) . '/src/Core/App.php';

    spl_autoload_register(function (string $class): void {
        $prefix = 'App\\';
        if (!str_starts_with($class, $prefix)) {
            return;
        }
        $relative = substr($class, strlen($prefix));
        $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require $file;
        }
    });

    App::boot(dirname(__DIR__), [
        'app' => require dirname(__DIR__) . '/config/app.php',
        'database' => require dirname(__DIR__) . '/config/database.php',
        'security' => require dirname(__DIR__) . '/config/security.php',
    ]);

    define('LMS_TESTS_BOOTED', true);
}

function testEmail(string $prefix = 'test'): string
{
    return $prefix . '_' . bin2hex(random_bytes(4)) . '@lms.test';
}

function createTestUser(string $role, string $status = Role::STATUS_ACTIVE): array
{
    $email = testEmail($role);
    $id = User::create([
        'name' => 'Test ' . ucfirst(str_replace('_', ' ', $role)),
        'email' => $email,
        'password' => 'Password123!',
    ]);

    $db = Database::connection();
    if ($role !== Role::STUDENT) {
        $db->prepare('UPDATE users SET role = :role WHERE id = :id')->execute(['role' => $role, 'id' => $id]);
    }
    if ($status !== Role::STATUS_PENDING) {
        $db->prepare('UPDATE users SET status = :status, approved_at = NOW() WHERE id = :id')
            ->execute(['status' => $status, 'id' => $id]);
    }

    return User::find($id) ?: [];
}

function cleanupUser(int $userId): void
{
    try {
        Database::connection()->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);
    } catch (\Throwable $e) {
    }
}

function createTestCourse(int $instructorId, string $status = CourseStatus::APPROVED, int $published = 1): int
{
    $id = Course::create([
        'title' => 'Test Course ' . bin2hex(random_bytes(3)),
        'description' => 'A test course for automated tests.',
        'instructor_id' => $instructorId,
    ]);
    Database::connection()
        ->prepare('UPDATE courses SET status = :status, published = :published WHERE id = :id')
        ->execute(['status' => $status, 'published' => $published, 'id' => $id]);
    return $id;
}

function cleanupCourse(int $courseId): void
{
    try {
        Database::connection()->prepare('DELETE FROM courses WHERE id = :id')->execute(['id' => $courseId]);
    } catch (\Throwable $e) {
    }
}

function cleanupEnrollment(?array $enrollment): void
{
    if (!$enrollment || empty($enrollment['id'])) {
        return;
    }
    try {
        Database::connection()->prepare('DELETE FROM enrollments WHERE id = :id')->execute(['id' => $enrollment['id']]);
    } catch (\Throwable $e) {
    }
}