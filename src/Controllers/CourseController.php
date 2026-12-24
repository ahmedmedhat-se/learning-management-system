<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Role;
use App\Core\Session;
use App\Models\Course;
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
        $enrollment = $userId ? Enrollment::find($userId, (int) $course['id']) : null;

        $this->view('courses/show', [
            'title' => $course['title'],
            'course' => $course,
            'lessons' => Lesson::byCourse((int) $course['id']),
            'quizzes' => Quiz::byCourse((int) $course['id']),
            'materials' => CourseMaterial::byCourse((int) $course['id']),
            'enrollment' => $enrollment,
            'canEnroll' => Role::canEnroll($role),
            'isEnrolled' => $enrollment && $enrollment['status'] === 'approved',
            'isPending' => $enrollment && $enrollment['status'] === 'pending',
        ]);
    }
}