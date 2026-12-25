<?php
declare(strict_types=1);

use App\Core\CourseStatus;
use App\Core\Database;
use App\Core\Role;
use App\Models\ApprovalRequest;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Quiz;
use Tests\Suite;

return static function (Suite $t): void {
    $instructor = createTestUser(Role::INSTRUCTOR);
    $admin = createTestUser(Role::ADMIN);
    $student = createTestUser(Role::STUDENT);
    $ta = createTestUser(Role::TEACHER_ASSISTANT);

    $courseId = createTestCourse((int) $instructor['id'], CourseStatus::APPROVED, 1);

    /* =========================================================
     * Action → pending queue
     * ========================================================= */

    $t->section('Approvals · lesson create');

    $lessonId = Lesson::create([
        'course_id' => $courseId,
        'title' => 'Pending Lesson',
        'content' => 'Content',
        'position' => 0,
    ]);
    $t->assertTrue($lessonId > 0, 'Lesson created');
    $t->assertSame('pending', Lesson::find($lessonId)['status'], 'Lesson starts pending');

    $reqId = ApprovalRequest::create(
        ApprovalRequest::ACTION_LESSON_CREATE,
        $lessonId,
        (int) $instructor['id'],
        ['title' => 'Pending Lesson']
    );
    $t->assertTrue($reqId > 0, 'Approval request created');

    $pending = ApprovalRequest::pending(ApprovalRequest::ACTION_LESSON_CREATE);
    $t->assertTrue(count($pending) >= 1, 'Pending lessons appear in queue');

    /* =========================================================
     * Approve → status flips
     * ========================================================= */

    $t->section('Approvals · admin approves');

    $approved = Database::connection()
        ->prepare('UPDATE lessons SET status = "published" WHERE id = :id')
        ->execute(['id' => $lessonId]);
    $t->assertTrue($approved, 'Lesson status updated to published');

    ApprovalRequest::markApproved($reqId, (int) $admin['id']);
    $fresh = ApprovalRequest::find($reqId);
    $t->assertSame('approved', $fresh['status'], 'Request marked approved');
    $t->assertNotNull($fresh['reviewed_by'], 'Reviewer recorded');
    $t->assertNotNull($fresh['reviewed_at'], 'Review time recorded');

    /* =========================================================
     * Reject → status reverts
     * ========================================================= */

    $t->section('Approvals · admin rejects');

    $quizId = Quiz::create([
        'course_id' => $courseId,
        'title' => 'Pending Quiz',
        'description' => 'Description',
    ]);
    $reqId2 = ApprovalRequest::create(
        ApprovalRequest::ACTION_QUIZ_CREATE,
        $quizId,
        (int) $instructor['id'],
        ['title' => 'Pending Quiz']
    );

    ApprovalRequest::markRejected($reqId2, (int) $admin['id']);
    Database::connection()
        ->prepare('UPDATE quizzes SET status = "rejected" WHERE id = :id')
        ->execute(['id' => $quizId]);

    $fresh = ApprovalRequest::find($reqId2);
    $t->assertSame('rejected', $fresh['status'], 'Request marked rejected');
    $t->assertSame('rejected', Quiz::find($quizId)['status'], 'Quiz status rejected');

    /* =========================================================
     * Counts
     * ========================================================= */

    $t->section('Approvals · counts');

    $counts = ApprovalRequest::pendingCountByType();
    $t->assertTrue(is_array($counts), 'Counts return array');
    $t->assertTrue(array_key_exists(ApprovalRequest::ACTION_LESSON_CREATE, $counts), 'Lesson count key exists');

    $total = ApprovalRequest::pendingCount();
    $t->assertTrue($total >= 0, 'Total pending count is non-negative');

    /* =========================================================
     * Describe
     * ========================================================= */

    $t->section('Approvals · human-readable description');

    $desc = ApprovalRequest::describe([
        'action_type' => ApprovalRequest::ACTION_LESSON_CREATE,
        'payload' => json_encode(['title' => 'My Lesson', 'course_title' => 'My Course']),
    ]);
    $t->assertTrue(str_contains($desc, 'My Lesson'), 'Lesson title appears in description');
    $t->assertTrue(str_contains($desc, 'My Course'), 'Course title appears in description');

    $desc = ApprovalRequest::describe([
        'action_type' => ApprovalRequest::ACTION_NAME_CHANGE,
        'payload' => json_encode(['new_name' => 'New Name']),
    ]);
    $t->assertTrue(str_contains($desc, 'New Name'), 'New name appears in description');

    /* =========================================================
     * Cleanup
     * ========================================================= */

    Database::connection()->prepare('DELETE FROM approval_requests WHERE actor_id = :id')
        ->execute(['id' => $instructor['id']]);
    Database::connection()->prepare('DELETE FROM lessons WHERE id = :id')->execute(['id' => $lessonId]);
    Database::connection()->prepare('DELETE FROM quizzes WHERE id = :id')->execute(['id' => $quizId]);

    cleanupCourse($courseId);
    cleanupUser((int) $instructor['id']);
    cleanupUser((int) $admin['id']);
    cleanupUser((int) $student['id']);
    cleanupUser((int) $ta['id']);
};