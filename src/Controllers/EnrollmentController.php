<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Role;
use App\Core\Session;
use App\Models\Course;
use App\Models\Enrollment;
use App\Support\Flash;

final class EnrollmentController extends Controller
{
    public function request(Request $request, string $courseId): void
    {
        $userId = (int) Session::get('user_id');
        $role = (string) Session::get('user_role', Role::STUDENT);

        if (!Role::canEnroll($role)) {
            http_response_code(403);
            $this->view('errors/error', [
                'title' => 'Forbidden',
                'code' => 403,
                'message' => 'Only students can enroll in courses.',
            ]);
            return;
        }

        $course = Course::find((int) $courseId);
        if (!$course || (int) $course['published'] !== 1 || $course['status'] !== 'approved') {
            Flash::set('danger', 'Course is not available for enrollment.');
            $this->redirect('/courses');
        }

        if (Enrollment::exists($userId, (int) $courseId)) {
            Flash::set('info', 'You already have an enrollment request for this course.');
            $this->redirect('/courses/' . (int) $courseId);
        }

        Enrollment::request($userId, (int) $courseId);
        Flash::set('success', 'Enrollment requested. Wait for instructor approval.');
        $this->redirect('/courses/' . (int) $courseId);
    }

    public function pending(Request $request): void
    {
        $userId = (int) Session::get('user_id');
        $role = (string) Session::get('user_role', Role::STUDENT);

        $enrollments = [];
        if ($role === Role::INSTRUCTOR) {
            $enrollments = Enrollment::pendingForInstructor($userId);
        } elseif ($role === Role::ADMIN) {
            $enrollments = Enrollment::pendingAll();
        }

        $this->view('enrollments/index', [
            'title' => 'Enrollment requests',
            'enrollments' => $enrollments,
        ]);
    }

    public function approve(Request $request, string $id): void
    {
        $this->authorizeReview((int) $id);

        $actorId = (int) Session::get('user_id');
        if (!Enrollment::approve((int) $id, $actorId)) {
            Flash::set('danger', 'Could not approve enrollment.');
            $this->redirect('/enrollments');
        }

        Flash::set('success', 'Enrollment approved.');
        $this->redirect('/enrollments');
    }

    public function reject(Request $request, string $id): void
    {
        $this->authorizeReview((int) $id);

        $actorId = (int) Session::get('user_id');
        if (!Enrollment::reject((int) $id, $actorId)) {
            Flash::set('danger', 'Could not reject enrollment.');
            $this->redirect('/enrollments');
        }

        Flash::set('success', 'Enrollment rejected.');
        $this->redirect('/enrollments');
    }

    private function authorizeReview(int $enrollmentId): void
    {
        $role = (string) Session::get('user_role', Role::STUDENT);
        $actorId = (int) Session::get('user_id');

        if ($role !== Role::INSTRUCTOR && $role !== Role::ADMIN) {
            http_response_code(403);
            $this->view('errors/error', [
                'title' => 'Forbidden',
                'code' => 403,
                'message' => 'Only instructors and administrators can review enrollments.',
            ]);
            exit;
        }

        if ($role === Role::ADMIN) {
            return;
        }

        $enrollment = Enrollment::find($enrollmentId);
        if (!$enrollment) {
            Flash::set('danger', 'Enrollment not found.');
            $this->redirect('/enrollments');
        }

        $course = Course::find((int) $enrollment['course_id']);
        if (!$course || (int) $course['instructor_id'] !== $actorId) {
            http_response_code(403);
            $this->view('errors/error', [
                'title' => 'Forbidden',
                'code' => 403,
                'message' => 'You cannot review enrollment for a course you do not own.',
            ]);
            exit;
        }
    }
}