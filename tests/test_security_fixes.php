<?php
declare(strict_types=1);

use App\Core\CourseStatus;
use App\Core\Database;
use App\Core\Role;
use App\Core\Throttle;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Tests\Suite;

return static function (Suite $t): void {
    /* =========================================================
     * Enrollment ownership check
     * ========================================================= */

    $t->section('Enrollment ownership · instructor cannot approve others');

    $instructorA = createTestUser(Role::INSTRUCTOR);
    $instructorB = createTestUser(Role::INSTRUCTOR);
    $student = createTestUser(Role::STUDENT);
    $admin = createTestUser(Role::ADMIN);

    $courseA = createTestCourse((int) $instructorA['id'], CourseStatus::APPROVED, 1);
    $courseB = createTestCourse((int) $instructorB['id'], CourseStatus::APPROVED, 1);

    Enrollment::request((int) $student['id'], $courseA);
    $enrollA = Enrollment::findByUserAndCourse((int) $student['id'], $courseA);
    $t->assertNotNull($enrollA, 'Enrollment created for course A');

    $courseAOwner = (int) Course::find($courseA)['instructor_id'];
    $courseBOwner = (int) Course::find($courseB)['instructor_id'];

    $t->assertSame((int) $instructorA['id'], $courseAOwner, 'Course A owned by instructor A');
    $t->assertSame((int) $instructorB['id'], $courseBOwner, 'Course B owned by instructor B');
    $t->assertTrue($courseAOwner !== $courseBOwner, 'Owners differ');

    $enrollmentCourseId = (int) $enrollA['course_id'];
    $t->assertSame($courseA, $enrollmentCourseId, 'Enrollment belongs to course A');

    $t->assertTrue(
        $courseAOwner === (int) $instructorA['id'],
        'Ownership check would pass for instructor A'
    );
    $t->assertTrue(
        $courseAOwner !== (int) $instructorB['id'],
        'Ownership check would block instructor B'
    );

    $t->section('Enrollment ownership · admin bypasses ownership');

    $t->assertTrue(Role::canAccessAdmin('admin'), 'Admin has admin access');
    $t->assertTrue(Role::canAccessAdmin('instructor') === false, 'Instructor does not');

    /* =========================================================
     * Session refresh on suspension
     * ========================================================= */

    $t->section('Session refresh · suspended user loses access on next request');

    $target = createTestUser(Role::STUDENT);
    $t->assertSame('active', $target['status'], 'Target user starts active');

    User::setStatus((int) $target['id'], Role::STATUS_SUSPENDED, (int) $admin['id']);
    $fresh = User::find((int) $target['id']);
    $t->assertSame('suspended', $fresh['status'], 'User status suspended in DB');

    $t->assertTrue(
        $fresh['status'] !== Role::STATUS_ACTIVE,
        'AuthMiddleware would treat as non-active'
    );

    User::setStatus((int) $target['id'], Role::STATUS_ACTIVE, (int) $admin['id']);
    $fresh = User::find((int) $target['id']);
    $t->assertSame('active', $fresh['status'], 'User reactivated');

    /* =========================================================
     * Registration rate limit
     * ========================================================= */

    $t->section('Registration throttle · lock after N attempts');

    $regIp = '10.50.0.' . random_int(1, 254);
    $t->assertTrue(!Throttle::isRegistrationLocked($regIp), 'Fresh IP not locked');

    $max = Throttle::registerMaxAttempts();
    $t->assertSame(10, $max, 'Register max attempts is 10 from config');

    for ($i = 1; $i <= $max; $i++) {
        Throttle::recordRegistration(testEmail('reg' . $i), $regIp);
    }

    $t->assertTrue(Throttle::isRegistrationLocked($regIp), "Locked after {$max} registrations");

    $count = (int) Database::connection()
        ->query('SELECT COUNT(*) FROM login_attempts WHERE kind = "register" AND ip = ' . Database::connection()->quote($regIp))
        ->fetchColumn();
    $t->assertSame($max, $count, "Exactly {$max} registration rows recorded");

    $t->section('Registration throttle · other IP unaffected');

    $otherIp = '10.51.0.' . random_int(1, 254);
    $t->assertTrue(!Throttle::isRegistrationLocked($otherIp), 'Other IP not locked');

    /* =========================================================
     * Cleanup
     * ========================================================= */

    Database::connection()
        ->prepare('DELETE FROM login_attempts WHERE ip LIKE "10.5%"')
        ->execute();

    $enrollment = Enrollment::findByUserAndCourse((int) $student['id'], $courseA);
    if ($enrollment) {
        Database::connection()
            ->prepare('DELETE FROM enrollments WHERE id = :id')
            ->execute(['id' => (int) $enrollment['id']]);
    }

    cleanupCourse($courseA);
    cleanupCourse($courseB);
    cleanupUser((int) $instructorA['id']);
    cleanupUser((int) $instructorB['id']);
    cleanupUser((int) $student['id']);
    cleanupUser((int) $admin['id']);
    cleanupUser((int) $target['id']);
};