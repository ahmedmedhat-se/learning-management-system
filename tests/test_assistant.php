<?php
declare(strict_types=1);

use App\Core\CourseStatus;
use App\Core\Role;
use App\Models\CourseAssistant;
use App\Models\CourseMaterial;
use Tests\Suite;

return static function (Suite $t): void {
    $t->section('Teacher Assistant · cannot create courses');
    $t->assertTrue(!Role::canCreateCourses('teacher_assistant'), 'Role helper blocks TA');

    $instructor = createTestUser(Role::INSTRUCTOR);
    $admin = createTestUser(Role::ADMIN);
    $assistant = createTestUser(Role::TEACHER_ASSISTANT);

    $course = createTestCourse((int) $instructor['id'], CourseStatus::APPROVED, 1);

    $t->section('Teacher Assistant · cannot self-assign');
    $t->assertTrue(!CourseAssistant::isAssistant($course, (int) $assistant['id']), 'TA not yet assigned');

    $t->section('Teacher Assistant · admin assigns course');
    $t->assertTrue(
        CourseAssistant::assign($course, (int) $assistant['id'], (int) $admin['id']),
        'Admin assigns TA to course'
    );
    $t->assertTrue(CourseAssistant::isAssistant($course, (int) $assistant['id']), 'TA is now assigned');

    $assignedCourses = CourseAssistant::coursesForAssistant((int) $assistant['id']);
    $assignedIds = array_map(static fn(array $c): int => (int) $c['id'], $assignedCourses);
    $t->assertTrue(in_array($course, $assignedIds, true), 'Assigned course appears in TA list');

    $t->section('Teacher Assistant · duplicate assign is idempotent');
    $t->assertTrue(
        !CourseAssistant::assign($course, (int) $assistant['id'], (int) $admin['id']),
        'Duplicate assignment returns false'
    );

    $t->section('Teacher Assistant · materials');

    $materialId = CourseMaterial::create([
        'course_id' => $course,
        'uploaded_by' => (int) $assistant['id'],
        'title' => 'TA Uploaded Material',
        'description' => 'Created by assistant.',
        'file_path' => 'test_' . bin2hex(random_bytes(4)) . '.pdf',
        'file_name' => 'original.pdf',
        'file_size' => 1024,
        'mime_type' => 'application/pdf',
    ]);
    $t->assertTrue($materialId > 0, 'Material record created');

    $t->assertTrue(
        CourseMaterial::updateMeta($materialId, 'Updated Title', 'Updated description'),
        'Material meta updated'
    );
    $updated = CourseMaterial::find($materialId);
    $t->assertSame('Updated Title', $updated['title'], 'Title updated');
    $t->assertSame('Updated description', $updated['description'], 'Description updated');

    $t->assertTrue(CourseMaterial::delete($materialId), 'Material deleted');
    $t->assertNull(CourseMaterial::find($materialId), 'Material no longer exists');

    $t->section('Teacher Assistant · restrictions');
    $t->assertTrue(!Role::canAccessAdmin('teacher_assistant'), 'TA cannot access admin');
    $t->assertTrue(!Role::canEnroll('teacher_assistant'), 'TA cannot enroll');

    $t->section('Teacher Assistant · admin removes assignment');
    $t->assertTrue(
        CourseAssistant::remove($course, (int) $assistant['id']),
        'Admin removes TA from course'
    );
    $t->assertTrue(
        !CourseAssistant::isAssistant($course, (int) $assistant['id']),
        'TA no longer assigned'
    );

    cleanupCourse($course);
    cleanupUser((int) $instructor['id']);
    cleanupUser((int) $admin['id']);
    cleanupUser((int) $assistant['id']);
};