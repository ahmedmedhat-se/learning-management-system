<?php
declare(strict_types=1);

use App\Core\Role;
use Tests\Suite;

return static function (Suite $t): void {
    $t->section('Role helpers');

    $t->assertTrue(Role::is('student'), 'student valid');
    $t->assertTrue(Role::is('teacher_assistant'), 'teacher_assistant valid');
    $t->assertTrue(Role::is('instructor'), 'instructor valid');
    $t->assertTrue(Role::is('admin'), 'admin valid');
    $t->assertTrue(!Role::is('superuser'), 'Unknown role rejected');

    $t->section('Permissions');
    $t->assertTrue(Role::canCreateCourses('instructor'), 'Instructor can create courses');
    $t->assertTrue(!Role::canCreateCourses('teacher_assistant'), 'TA cannot create courses');
    $t->assertTrue(!Role::canCreateCourses('student'), 'Student cannot create courses');
    $t->assertTrue(!Role::canCreateCourses('admin'), 'Admin cannot create courses');

    $t->assertTrue(Role::canUploadMaterials('teacher_assistant'), 'TA can upload materials');
    $t->assertTrue(Role::canUploadMaterials('instructor'), 'Instructor can upload materials');
    $t->assertTrue(Role::canUploadMaterials('admin'), 'Admin can upload materials');
    $t->assertTrue(!Role::canUploadMaterials('student'), 'Student cannot upload materials');

    $t->assertTrue(Role::canEnroll('student'), 'Student can enroll');
    $t->assertTrue(!Role::canEnroll('teacher_assistant'), 'TA cannot enroll');
    $t->assertTrue(!Role::canEnroll('instructor'), 'Instructor cannot enroll');
    $t->assertTrue(!Role::canEnroll('admin'), 'Admin cannot enroll');

    $t->assertTrue(Role::canAccessAdmin('admin'), 'Admin can access admin');
    $t->assertTrue(!Role::canAccessAdmin('instructor'), 'Instructor cannot access admin');

    $t->section('Navigation');
    $t->assertSame(2, count(Role::navItems('student')), 'Student sees 2 nav items');
    $t->assertSame(3, count(Role::navItems('teacher_assistant')), 'TA sees 3 nav items');
    $t->assertSame(3, count(Role::navItems('instructor')), 'Instructor sees 3 nav items');
    $t->assertSame(3, count(Role::navItems('admin')), 'Admin sees 3 nav items');
};