<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\CourseStatus;
use App\Core\Request;
use App\Core\Role;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Course;
use App\Models\CourseAssistant;
use App\Models\CourseMaterial;
use App\Models\Lesson;
use App\Security\Sanitizer;
use App\Support\Flash;

final class TeachController extends Controller
{
    private function requireInstructor(): void
    {
        $role = (string) Session::get('user_role', Role::STUDENT);
        if (!Role::canCreateCourses($role)) {
            http_response_code(403);
            $this->view('errors/error', [
                'title' => 'Forbidden',
                'code' => 403,
                'message' => 'Only instructors can access the Instructor Studio.',
            ]);
            exit;
        }
    }

    public function index(Request $request): void
    {
        $this->requireInstructor();
        $userId = (int) Session::get('user_id');

        $courses = Course::byInstructor($userId);
        $assistants = [];

        foreach ($courses as $course) {
            $assistants[(int) $course['id']] = CourseAssistant::assistantsForCourse((int) $course['id']);
        }

        $this->view('teach/index', [
            'title' => 'Instructor Studio',
            'courses' => $courses,
            'assistants' => $assistants,
        ]);
    }

    public function storeCourse(Request $request): void
    {
        $this->requireInstructor();

        $data = [
            'title' => Sanitizer::string($request->input('title')),
            'description' => Sanitizer::string($request->input('description')),
        ];

        $validator = (new Validator($data))
            ->required('title')->max('title', 180)
            ->required('description');

        if ($validator->fails()) {
            Flash::set('danger', 'Please provide a title and description.');
            $this->redirect('/teach');
        }

        Course::create([
            'title' => $data['title'],
            'description' => $data['description'],
            'instructor_id' => (int) Session::get('user_id'),
        ]);

        Flash::set('info', 'Course submitted for admin approval.');
        $this->redirect('/teach');
    }

    public function publish(Request $request, string $id): void
    {
        $this->requireInstructor();

        $course = Course::find((int) $id);
        if (!$course || (int) $course['instructor_id'] !== (int) Session::get('user_id')) {
            http_response_code(403);
            exit('Forbidden.');
        }

        if ($course['status'] !== CourseStatus::APPROVED) {
            Flash::set('danger', 'This course must be approved by an admin before it can be published.');
            $this->redirect('/teach');
        }

        Course::setPublished((int) $id, 1, (int) Session::get('user_id'));
        Flash::set('success', 'Course published.');
        $this->redirect('/teach');
    }

    public function unpublish(Request $request, string $id): void
    {
        $this->requireInstructor();

        $course = Course::find((int) $id);
        if (!$course || (int) $course['instructor_id'] !== (int) Session::get('user_id')) {
            http_response_code(403);
            exit('Forbidden.');
        }

        Course::setPublished((int) $id, 0, (int) Session::get('user_id'));
        Flash::set('success', 'Course unpublished.');
        $this->redirect('/teach');
    }

    public function storeLesson(Request $request): void
    {
        $this->requireInstructor();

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

        Flash::set('success', 'Lesson added.');
        $this->redirect('/teach');
    }

    public function assignAssistant(Request $request, string $courseId): void
    {
        $this->requireInstructor();

        $course = Course::find((int) $courseId);
        if (!$course || (int) $course['instructor_id'] !== (int) Session::get('user_id')) {
            http_response_code(403);
            exit('Forbidden.');
        }

        $assistantId = Sanitizer::int($request->input('assistant_id'));
        $assistant = \App\Models\User::find($assistantId);

        if (!$assistant || $assistant['role'] !== Role::TEACHER_ASSISTANT) {
            Flash::set('danger', 'User is not a teacher assistant.');
            $this->redirect('/teach');
        }

        if (CourseAssistant::assign((int) $courseId, $assistantId, (int) Session::get('user_id'))) {
            Flash::set('success', 'Assistant assigned.');
        } else {
            Flash::set('info', 'Assistant already assigned.');
        }
        $this->redirect('/teach');
    }

    public function removeAssistant(Request $request, string $courseId, string $assistantId): void
    {
        $this->requireInstructor();

        $course = Course::find((int) $courseId);
        if (!$course || (int) $course['instructor_id'] !== (int) Session::get('user_id')) {
            http_response_code(403);
            exit('Forbidden.');
        }

        CourseAssistant::remove((int) $courseId, (int) $assistantId);
        Flash::set('success', 'Assistant removed.');
        $this->redirect('/teach');
    }

    public function editCourse(Request $request, string $id): void
    {
        $this->requireInstructor();

        $course = Course::find((int) $id);
        if (!$course || (int) $course['instructor_id'] !== (int) Session::get('user_id')) {
            http_response_code(403);
            exit('Forbidden.');
        }

        $this->view('teach/course_edit', [
            'title' => 'Edit course',
            'course' => $course,
        ]);
    }

    public function updateCourse(Request $request, string $id): void
    {
        $this->requireInstructor();

        $course = Course::find((int) $id);
        if (!$course || (int) $course['instructor_id'] !== (int) Session::get('user_id')) {
            http_response_code(403);
            exit('Forbidden.');
        }

        $title = Sanitizer::string($request->input('title'));
        $description = Sanitizer::string($request->input('description'));

        $validator = (new Validator(['title' => $title, 'description' => $description]))
            ->required('title')->max('title', 180)
            ->required('description');

        if ($validator->fails()) {
            Flash::set('danger', 'Please provide a valid title and description.');
            $this->redirect('/teach/courses/' . (int) $id . '/edit');
        }

        \App\Core\Database::connection()
            ->prepare('UPDATE courses SET title = :title, description = :description WHERE id = :id')
            ->execute(['title' => $title, 'description' => $description, 'id' => (int) $id]);

        Flash::set('success', 'Course updated.');
        $this->redirect('/teach');
    }

    public function deleteCourse(Request $request, string $id): void
    {
        $this->requireInstructor();

        $course = Course::find((int) $id);
        if (!$course || (int) $course['instructor_id'] !== (int) Session::get('user_id')) {
            http_response_code(403);
            exit('Forbidden.');
        }

        Course::delete((int) $id);
        Flash::set('success', 'Course deleted.');
        $this->redirect('/teach');
    }

    public function lessons(Request $request, string $id): void
    {
        $this->requireInstructor();

        $course = Course::find((int) $id);
        if (!$course || (int) $course['instructor_id'] !== (int) Session::get('user_id')) {
            http_response_code(403);
            exit('Forbidden.');
        }

        $this->view('teach/lessons', [
            'title' => 'Lessons · ' . $course['title'],
            'course' => $course,
            'lessons' => Lesson::byCourse((int) $id),
        ]);
    }
}
