<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Role;
use App\Core\Session;
use App\Models\Course;
use App\Models\CourseAssistant;
use App\Models\CourseMaterial;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Quiz;

final class CourseController extends Controller
{
    public function catalog(Request $request): void
    {
        $this->view('courses/catalog', [
            'title' => 'Course Catalog',
            'courses' => Course::published(),
        ]);
    }

    public function show(Request $request, string $id): void
    {
        $course = Course::findWithInstructor((int) $id);
        if (!$course) {
            http_response_code(404);
            $this->view('errors/error', ['code' => 404, 'message' => 'Course not found.']);
            return;
        }

        $userId = (int) Session::get('user_id');
        $role = (string) Session::get('user_role', Role::STUDENT);
        $enrollment = $userId ? Enrollment::findByUserAndCourse($userId, (int) $course['id']) : null;

        $lessons = Lesson::byCourse((int) $course['id']);
        $quizzes = Quiz::byCourse((int) $course['id']);
        $materials = CourseMaterial::byCourse((int) $course['id']);

        // Students only see approved/published content. Instructors, TAs,
        // and admins see everything — including pending items under review.
        if ($role === Role::STUDENT) {
            $lessons = array_values(array_filter(
                $lessons,
                static fn(array $l): bool => ($l['status'] ?? 'pending') === 'published'
            ));
            $quizzes = array_values(array_filter(
                $quizzes,
                static fn(array $q): bool => ($q['status'] ?? 'pending') === 'approved'
            ));
            $materials = array_values(array_filter(
                $materials,
                static fn(array $m): bool => ($m['status'] ?? 'pending') === 'approved'
            ));
        }

        $this->view('courses/show', [
            'title' => $course['title'],
            'course' => $course,
            'lessons' => $lessons,
            'quizzes' => $quizzes,
            'materials' => $materials,
            'enrollment' => $enrollment,
            'canEnroll' => Role::canEnroll($role),
            'isEnrolled' => $enrollment && $enrollment['status'] === 'approved',
            'isPending' => $enrollment && $enrollment['status'] === 'pending',
        ]);
    }

    public function downloadMaterial(Request $request, string $materialId): void
    {
        $material = CourseMaterial::find((int) $materialId);
        if (!$material) {
            http_response_code(404);
            exit('Not found.');
        }

        $course = Course::find((int) $material['course_id']);
        if (!$course) {
            http_response_code(404);
            exit('Not found.');
        }

        $userId = (int) Session::get('user_id', 0);
        $role = (string) Session::get('user_role', '');

        $allowed = false;

        if ($role === Role::ADMIN) {
            $allowed = true;
        } elseif ($role === Role::INSTRUCTOR && (int) $course['instructor_id'] === $userId) {
            $allowed = true;
        } elseif ($role === Role::TEACHER_ASSISTANT && CourseAssistant::isAssistant((int) $course['id'], $userId)) {
            $allowed = true;
        } elseif ($role === Role::STUDENT) {
            if (($material['status'] ?? 'pending') === 'approved') {
                $enrollment = Enrollment::findByUserAndCourse($userId, (int) $course['id']);
                if ($enrollment && $enrollment['status'] === 'approved') {
                    $allowed = true;
                }
            }
        }

        if (!$allowed) {
            http_response_code(403);
            $this->view('errors/error', [
                'title' => 'Forbidden',
                'code' => 403,
                'message' => 'You do not have access to this material.',
            ]);
            return;
        }

        $path = CourseMaterial::absolutePath((string) $material['file_path']);
        if (!is_file($path)) {
            http_response_code(404);
            exit('File not found.');
        }

        $fileName = (string) ($material['file_name'] ?? basename($path));
        $mime = (string) ($material['mime_type'] ?? 'application/octet-stream');

        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . addslashes($fileName) . '"');
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }
}