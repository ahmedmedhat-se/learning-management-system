<?php
declare(strict_types=1);

use App\Core\CourseStatus;
use App\Core\Role;
use App\Models\Enrollment;
use App\Models\User;
use App\Security\Hash;
use Tests\Suite;

return static function (Suite $t): void {
    $t->section('Student · registration');

    $studentEmail = testEmail('student');
    $t->assertNull(User::findByEmail($studentEmail), 'New email is not registered yet');

    $studentId = User::create([
        'name' => 'Test Student',
        'email' => $studentEmail,
        'password' => 'Password123!',
    ]);
    $t->assertTrue($studentId > 0, 'User::create returns a positive id');

    $student = User::find($studentId);
    $t->assertNotNull($student, 'Student can be retrieved');
    $t->assertSame('student', $student['role'], 'Default role is student');
    $t->assertSame('pending', $student['status'], 'New user starts pending');
    $t->assertTrue(Hash::check('Password123!', $student['password']), 'Password verifies');
    $t->assertTrue($student['password'] !== 'Password123!', 'Password is hashed');

    $t->section('Student · cannot create courses');
    $t->assertTrue(!Role::canCreateCourses('student'), 'Role helper blocks student');

    $t->section('Student · cannot upload materials');
    $t->assertTrue(!Role::canUploadMaterials('student'), 'Role helper blocks student');

    $t->section('Student · enrollment flow');

    $instructor = createTestUser(Role::INSTRUCTOR);
    $course = createTestCourse((int) $instructor['id'], CourseStatus::APPROVED, 1);

    $enrolled = Enrollment::request((int) $student['id'], $course);
    $t->assertTrue($enrolled, 'Enrollment request accepted');

    $found = Enrollment::findByUserAndCourse((int) $student['id'], $course);
    $t->assertNotNull($found, 'Enrollment row exists');
    $t->assertSame('pending', $found['status'], 'Enrollment starts pending');

    $admin = createTestUser(Role::ADMIN);
    $t->assertTrue(Enrollment::approve((int) $found['id'], (int) $admin['id']), 'Admin approves enrollment');

    $found = Enrollment::findByUserAndCourse((int) $student['id'], $course);
    $t->assertSame('approved', $found['status'], 'Enrollment status approved');
    $t->assertNotNull($found['reviewed_by'], 'Reviewer recorded');
    $t->assertNotNull($found['reviewed_at'], 'Review timestamp recorded');

    $approvedCourses = Enrollment::approvedForUser((int) $student['id']);
    $t->assertTrue(count($approvedCourses) >= 1, 'Student has approved enrollments');

    $t->section('Student · name change requires approval');

    User::requestNameChange((int) $student['id'], 'New Student Name');
    $student = User::find((int) $student['id']);
    $t->assertSame('Test Student', $student['name'], 'Displayed name unchanged');
    $t->assertSame('New Student Name', $student['pending_name'], 'Pending name stored');

    User::approveNameChange((int) $student['id'], (int) $admin['id']);
    $student = User::find((int) $student['id']);
    $t->assertSame('New Student Name', $student['name'], 'Approved name applied');
    $t->assertNull($student['pending_name'], 'Pending name cleared');

    cleanupEnrollment(Enrollment::findByUserAndCourse((int) $student['id'], $course));
    cleanupCourse($course);
    cleanupUser((int) $instructor['id']);
    cleanupUser((int) $admin['id']);
    cleanupUser((int) $student['id']);
};