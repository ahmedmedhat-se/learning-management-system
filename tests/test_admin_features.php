<?php
declare(strict_types=1);

use App\Core\CourseStatus;
use App\Core\Database;
use App\Core\Role;
use App\Models\Course;
use App\Models\User;
use Tests\Suite;

return static function (Suite $t): void {
    $admin = createTestUser(Role::ADMIN);

    /* =========================================================
     * Admin dashboard stats
     * ========================================================= */

    $t->section('Admin · stats aggregation');

    $userBefore = (int) Database::connection()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $courseBefore = (int) Database::connection()->query('SELECT COUNT(*) FROM courses')->fetchColumn();

    $student = createTestUser(Role::STUDENT);
    $instructor = createTestUser(Role::INSTRUCTOR);
    $pending = createTestUser(Role::STUDENT, Role::STATUS_PENDING);
    $suspended = createTestUser(Role::STUDENT, Role::STATUS_SUSPENDED);
    $pendingCourse = createTestCourse((int) $instructor['id'], CourseStatus::PENDING, 0);
    $approvedCourse = createTestCourse((int) $instructor['id'], CourseStatus::APPROVED, 0);

    $userAfter = (int) Database::connection()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $courseAfter = (int) Database::connection()->query('SELECT COUNT(*) FROM courses')->fetchColumn();

    $t->assertSame(4, $userAfter - $userBefore, 'Stats math: 4 users added');
    $t->assertSame(2, $courseAfter - $courseBefore, 'Stats math: 2 courses added');

    $all = User::allWithStatus('');
    $pendingUsers = 0;
    foreach ($all as $u) {
        if (($u['status'] ?? '') === 'pending') $pendingUsers++;
    }
    $t->assertTrue($pendingUsers >= 1, 'At least one pending user exists');

    $pendingCourses = 0;
    foreach (Course::allForAdmin('pending') as $c) {
        if (($c['status'] ?? '') === CourseStatus::PENDING) $pendingCourses++;
    }
    $t->assertTrue($pendingCourses >= 1, 'At least one pending course exists');

    /* =========================================================
     * Admin audit log query
     * ========================================================= */

    $t->section('Admin · audit log');

    $auditBefore = (int) Database::connection()->query('SELECT COUNT(*) FROM role_audit')->fetchColumn();

    User::approve((int) $pending['id'], Role::INSTRUCTOR, (int) $admin['id']);

    $auditAfter = (int) Database::connection()->query('SELECT COUNT(*) FROM role_audit')->fetchColumn();
    $t->assertSame(1, $auditAfter - $auditBefore, 'Approval wrote one audit row');

    $entries = Database::connection()
        ->query(
            'SELECT a.*, u.name AS target_name, u.email AS target_email, c.name AS actor_name
             FROM role_audit a
             JOIN users u ON u.id = a.user_id
             JOIN users c ON c.id = a.changed_by
             ORDER BY a.created_at DESC
             LIMIT 5'
        )
        ->fetchAll();

    $t->assertTrue(count($entries) >= 1, 'Audit log returns entries');

    $latest = $entries[0];
    $t->assertSame((int) $pending['id'], (int) $latest['user_id'], 'Latest entry targets approved user');
    $t->assertSame((int) $admin['id'], (int) $latest['changed_by'], 'Latest entry records admin actor');
    $t->assertSame('instructor', $latest['new_role'], 'Latest entry records new role');
    $t->assertSame('active', $latest['new_status'], 'Latest entry records new status');
    $t->assertNotNull($latest['target_name'], 'Joined target name present');
    $t->assertNotNull($latest['actor_name'], 'Joined actor name present');

    /* =========================================================
     * Admin unlocks rate-limited account
     * ========================================================= */

    $t->section('Admin · unlock rate-limited account');

    $lockedEmail = testEmail('locked');
    $lockIp = '10.9.0.' . random_int(1, 254);

    for ($i = 0; $i < 5; $i++) {
        Database::connection()
            ->prepare('INSERT INTO login_attempts (email, ip, success, attempted_at) VALUES (:email, :ip, 0, NOW())')
            ->execute(['email' => $lockedEmail, 'ip' => $lockIp]);
    }

    $attemptsBefore = (int) Database::connection()
        ->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = :email')
        ->execute(['email' => $lockedEmail])
        ? (int) Database::connection()
            ->query('SELECT COUNT(*) FROM login_attempts WHERE email = ' . Database::connection()->quote($lockedEmail))
            ->fetchColumn()
        : 0;
    $t->assertSame(5, $attemptsBefore, 'Five failed attempts recorded for locked email');

    Database::connection()
        ->prepare('DELETE FROM login_attempts WHERE email = :email')
        ->execute(['email' => $lockedEmail]);

    $attemptsAfter = (int) Database::connection()
        ->query('SELECT COUNT(*) FROM login_attempts WHERE email = ' . Database::connection()->quote($lockedEmail))
        ->fetchColumn();
    $t->assertSame(0, $attemptsAfter, 'Attempts cleared after unlock');

    /* =========================================================
     * Unlock does not affect other users
     * ========================================================= */

    $t->section('Admin · unlock is scoped to one email');

    $otherEmail = testEmail('other');
    for ($i = 0; $i < 3; $i++) {
        Database::connection()
            ->prepare('INSERT INTO login_attempts (email, ip, success, attempted_at) VALUES (:email, :ip, 0, NOW())')
            ->execute(['email' => $otherEmail, 'ip' => $lockIp]);
    }

    $otherBefore = (int) Database::connection()
        ->query('SELECT COUNT(*) FROM login_attempts WHERE email = ' . Database::connection()->quote($otherEmail))
        ->fetchColumn();
    $t->assertSame(3, $otherBefore, 'Other user has 3 failed attempts');

    Database::connection()
        ->prepare('DELETE FROM login_attempts WHERE email = :email')
        ->execute(['email' => $lockedEmail]);

    $otherAfter = (int) Database::connection()
        ->query('SELECT COUNT(*) FROM login_attempts WHERE email = ' . Database::connection()->quote($otherEmail))
        ->fetchColumn();
    $t->assertSame(3, $otherAfter, 'Other user attempts untouched');

    /* =========================================================
     * Cleanup
     * ========================================================= */

    Database::connection()
        ->prepare('DELETE FROM login_attempts WHERE email IN (:a, :b)')
        ->execute(['a' => $lockedEmail, 'b' => $otherEmail]);

    cleanupCourse($pendingCourse);
    cleanupCourse($approvedCourse);
    cleanupUser((int) $admin['id']);
    cleanupUser((int) $student['id']);
    cleanupUser((int) $instructor['id']);
    cleanupUser((int) $pending['id']);
    cleanupUser((int) $suspended['id']);
};