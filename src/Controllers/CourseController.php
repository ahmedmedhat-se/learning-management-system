<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\Course;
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
            $this->view('errors/404', ['title' => 'Course not found']);
            return;
        }

        $userId = (int) Session::get('user_id');
        $this->view('courses/show', [
            'title' => $course['title'],
            'course' => $course,
            'lessons' => Lesson::byCourse((int) $course['id']),
            'quizzes' => Quiz::byCourse((int) $course['id']),
            'enrolled' => $userId ? Enrollment::exists($userId, (int) $course['id']) : false,
        ]);
    }

    public function enroll(Request $request, string $id): void
    {
        $userId = (int) Session::get('user_id');
        if (!Enrollment::enroll($userId, (int) $id)) {
            $this->redirect('/courses/' . (int) $id);
        }
        $this->redirect('/courses/' . (int) $id);
    }
}