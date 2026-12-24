<?php
declare(strict_types=1);

use App\Core\Role;
use App\Models\Course;
use Tests\Suite;

return static function (Suite $t): void {
    $t->section('Instructor · create course');

    $instructor = createTestUser(Role::INSTRUCTOR);
    $admin = createTestUser(Role::ADMIN);

    $courseId = Course::create([
        'title' => 'Instructor Test Course',
        'description' => 'Created by instructor.',
        'instructor_id' => (int) $instructor['id'],
    ]);
    $t->assertTrue($courseId > 0, 'Course created');

    $created = Course::find($courseId);
    $t->assertSame('pending', $created['status'], 'New course is pending admin approval');
    $t->assertSame(0, (int) $created['published'], 'Course not published yet');

    $t->section('Instructor · cannot publish without approval');
    $t->assertTrue(!Course::setPublished($courseId, 1, (int) $instructor['id']), 'Publish blocked until approved');

    $t->section('Instructor · admin approves then instructor publishes');

    $t->assertTrue(Course::approve($courseId, (int) $admin['id']), 'Admin approves course');
    $created = Course::find($courseId);
    $t->assertSame('approved', $created['status'], 'Status approved');
    $t->assertNotNull($created['reviewed_by'], 'Reviewer recorded');
    $t->assertNotNull($created['reviewed_at'], 'Reviewed timestamp recorded');

    $t->assertTrue(Course::setPublished($courseId, 1, (int) $instructor['id']), 'Instructor publishes');
    $created = Course::find($courseId);
    $t->assertSame(1, (int) $created['published'], 'Course is published');

    $publishedIds = array_map(
        static fn(array $c): int => (int) $c['id'],
        Course::published()
    );
    $t->assertTrue(in_array($courseId, $publishedIds, true), 'Published course appears in catalog');

    $t->section('Instructor · cannot enroll');
    $t->assertTrue(!Role::canEnroll('instructor'), 'Role helper blocks instructor');

    cleanupCourse($courseId);
    cleanupUser((int) $instructor['id']);
    cleanupUser((int) $admin['id']);
};