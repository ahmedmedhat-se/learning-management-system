<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Security\Sanitizer;

final class TeachController extends Controller
{
    public function index(Request $request): void
    {
        $userId = (int) Session::get('user_id');
        $this->view('teach/index', [
            'title' => 'Instructor Studio',
            'courses' => Course::byInstructor($userId),
        ]);
    }

    public function storeCourse(Request $request): void
    {
        $data = [
            'title' => Sanitizer::string($request->input('title')),
            'description' => Sanitizer::string($request->input('description')),
        ];

        $validator = (new Validator($data))->required('title')->max('title', 180)->required('description');
        if ($validator->fails()) {
            $this->redirect('/teach');
        }

        Course::create([
            'title' => $data['title'],
            'description' => $data['description'],
            'instructor_id' => (int) Session::get('user_id'),
            'published' => 0,
        ]);

        $this->redirect('/teach');
    }

    public function publish(Request $request, string $id): void
    {
        $course = Course::find((int) $id);
        if (!$course || (int) $course['instructor_id'] !== (int) Session::get('user_id')) {
            http_response_code(403);
            exit('Forbidden.');
        }

        Course::updateCourse((int) $id, [
            'title' => $course['title'],
            'description' => $course['description'],
            'published' => 1,
        ]);

        $this->redirect('/teach');
    }

    public function storeLesson(Request $request): void
    {
        $courseId = Sanitizer::int($request->input('course_id'));
        $course = Course::find($courseId);
        if (!$course || (int) $course['instructor_id'] !== (int) Session::get('user_id')) {
            http_response_code(403);
            exit('Forbidden.');
        }

        Lesson::create([
            'course_id' => $courseId,
            'title' => Sanitizer::string($request->input('title')),
            'content' => Sanitizer::string($request->input('content')),
            'position' => Sanitizer::int($request->input('position')),
        ]);

        $this->redirect('/teach');
    }
}