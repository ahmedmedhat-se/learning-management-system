<?php
declare(strict_types=1);

use App\Core\Role;
use App\Models\Course;
use App\Models\User;
use Tests\Suite;

return static function (Suite $t): void {
    $t->section('Admin · role restrictions');
    $t->assertTrue(!Role::canCreateCourses('admin'), 'Admin cannot create courses');
    $t->assertTrue(!Role::canEnroll('admin'), 'Admin cannot enroll');
    $t->assertTrue(Role::canAccessAdmin('admin'), 'Admin can access admin panel');

    $admin = createTestUser(Role::ADMIN);
    $instructor = createTestUser(Role::INSTRUCTOR);

    $t->section('Admin · approves pending user');

    $pending = createTestUser(Role::STUDENT, Role::STATUS_PENDING);
    $t->assertSame('pending', $pending['status'], 'New user is pending');

    $approved = User::approve((int) $pending['id'], Role::INSTRUCTOR, (int) $admin['id']);
    $t->assertTrue($approved, 'User approved as instructor');

    $pending = User::find((int) $pending['id']);
    $t->assertSame('instructor', $pending['role'], 'Role updated to instructor');
    $t->assertSame('active', $pending['status'], 'Status active');
    $t->assertNotNull($pending['approved_by'], 'Approver recorded');
    $t->assertNotNull($pending['approved_at'], 'Approval timestamp recorded');

    $t->section('Admin · approves course');

    $course = Course::create([
        'title' => 'Pending Course for Admin',
        'description' => 'Needs approval.',
        'instructor_id' => (int) $instructor['id'],
    ]);
    $t->assertSame('pending', Course::find($course)['status'], 'Course starts pending');

    $t->assertTrue(Course::approve($course, (int) $admin['id']), 'Admin approves course');
    $t->assertSame('approved', Course::find($course)['status'], 'Course approved');

    $t->section('Admin · rejects course');

    $course2 = Course::create([
        'title' => 'Course to Reject',
        'description' => 'Will be rejected.',
        'instructor_id' => (int) $instructor['id'],
    ]);
    $t->assertTrue(Course::reject($course2, (int) $admin['id']), 'Admin rejects course');
    $t->assertSame('rejected', Course::find($course2)['status'], 'Course rejected');

    $t->section('Admin · suspends and reactivates user');

    $target = createTestUser(Role::STUDENT);
    $t->assertTrue(
        User::setStatus((int) $target['id'], Role::STATUS_SUSPENDED, (int) $admin['id']),
        'User suspended'
    );
    $t->assertSame('suspended', User::find((int) $target['id'])['status'], 'Status suspended');

    $t->assertTrue(
        User::setStatus((int) $target['id'], Role::STATUS_ACTIVE, (int) $admin['id']),
        'User reactivated'
    );
    $t->assertSame('active', User::find((int) $target['id'])['status'], 'Status active');

    cleanupCourse($course);
    cleanupCourse($course2);
    cleanupUser((int) $admin['id']);
    cleanupUser((int) $pending['id']);
    cleanupUser((int) $instructor['id']);
    cleanupUser((int) $target['id']);
};