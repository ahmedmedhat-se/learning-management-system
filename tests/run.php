<?php
declare(strict_types=1);

require __DIR__ . '/helpers.php';
require __DIR__ . '/Suite.php';

use App\Core\App;
use App\Core\Database;
use App\Core\Role;
use Tests\Suite;

echo "\033[1mLMS Test Suite\033[0m\n";
echo str_repeat('─', 60) . "\n";

/* ---------- Health checks ---------- */

echo "\n\033[1mHealth checks\033[0m\n";

$health = new Suite('health');

$health->assertTrue(App::config('app.name') !== null, 'App config loaded');
$health->assertTrue(App::config('database.host') !== null, 'Database config loaded');
$health->assertTrue(App::config('security.session_name') !== null, 'Security config loaded');

$dbOk = false;
try {
    Database::connection()->query('SELECT 1');
    $dbOk = true;
} catch (\Throwable $e) {
    $health->assertTrue(false, 'Database unreachable: ' . $e->getMessage());
}
if ($dbOk) {
    $health->assertTrue(true, 'Database connection works');
}

$health->assertTrue(Role::is(Role::STUDENT), 'Role class loaded');
$health->assertTrue(Role::is(Role::TEACHER_ASSISTANT), 'Teacher assistant role exists');
$health->assertTrue(Role::is(Role::INSTRUCTOR), 'Instructor role exists');
$health->assertTrue(Role::is(Role::ADMIN), 'Admin role exists');

$expectedTables = [
    'users', 'courses', 'lessons', 'enrollments', 'quizzes',
    'quiz_questions', 'quiz_attempts', 'role_audit',
    'course_materials', 'course_assistants',
];

try {
    $existing = Database::connection()
        ->query('SHOW TABLES')
        ->fetchAll(PDO::FETCH_COLUMN);

    foreach ($expectedTables as $table) {
        $health->assertTrue(in_array($table, $existing, true), "Table `{$table}` exists");
    }
} catch (\Throwable $e) {
    $health->assertTrue(false, 'Could not list tables: ' . $e->getMessage());
}

$health->summary();

if ($health->failed > 0) {
    echo "\n\033[31mHealth checks failed. Aborting test suites.\033[0m\n";
    exit(1);
}

/* ---------- Role suites ---------- */

$suites = [
    'Hash'           => __DIR__ . '/test_hashes.php',
    'Validator'      => __DIR__ . '/test_validator.php',
    'Sanitizer'      => __DIR__ . '/test_sanitizer.php',
    'Roles'          => __DIR__ . '/test_roles.php',
    'Throttle'       => __DIR__ . '/test_throttle.php',
    'Student'        => __DIR__ . '/test_student.php',
    'Instructor'     => __DIR__ . '/test_instructor.php',
    'Assistant'      => __DIR__ . '/test_assistant.php',
    'Admin'          => __DIR__ . '/test_admin.php',
    'AdminFeatures'  => __DIR__ . '/test_admin_features.php',
    'LessonsQuizzes' => __DIR__ . '/test_lessons_quizzes.php',
    'SecurityFixes'  => __DIR__ . '/test_security_fixes.php',
    'EmailVerification' => __DIR__ . '/test_email_verification.php',
    'Approvals' => __DIR__ . '/test_approvals.php',
];

$totalPassed = 0;
$totalFailed = 0;

foreach ($suites as $name => $file) {
    echo "\n\033[1m━━━ {$name} ━━━\033[0m\n";
    $suite = new Suite($name);
    $runner = require $file;
    $runner($suite);
    $suite->summary();
    $totalPassed += $suite->passed;
    $totalFailed += $suite->failed;
}

echo "\n" . str_repeat('═', 60) . "\n";
echo sprintf(
    "\033[1mTOTAL: %d passed · %d failed\033[0m\n",
    $totalPassed,
    $totalFailed
);

exit($totalFailed > 0 ? 1 : 0);