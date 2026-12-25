<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Role;
use App\Core\Session;
use App\Core\Validator;
use App\Models\ApprovalRequest;
use App\Models\Course;
use App\Models\Quiz;
use App\Security\Sanitizer;
use App\Support\Flash;

final class QuizAuthoringController extends Controller
{
    private function requireInstructor(): void
    {
        $role = (string) Session::get('user_role', Role::STUDENT);
        if (!Role::canCreateCourses($role)) {
            http_response_code(403);
            $this->view('errors/error', [
                'title' => 'Forbidden',
                'code' => 403,
                'message' => 'Only instructors can author quizzes.',
            ]);
            exit;
        }
    }

    private function ownsCourse(int $courseId): bool
    {
        $course = Course::find($courseId);
        return $course && (int) $course['instructor_id'] === (int) Session::get('user_id');
    }

    private function ownsQuiz(int $quizId): ?array
    {
        $quiz = Quiz::find($quizId);
        if (!$quiz) {
            return null;
        }
        if (!$this->ownsCourse((int) $quiz['course_id'])) {
            return null;
        }
        return $quiz;
    }

    public function index(Request $request): void
    {
        $this->requireInstructor();
        $userId = (int) Session::get('user_id');
        $courses = Course::byInstructor($userId);

        $quizzesByCourse = [];
        foreach ($courses as $c) {
            $quizzesByCourse[(int) $c['id']] = Quiz::byCourse((int) $c['id']);
        }

        $this->view('teach/quizzes', [
            'title' => 'Quiz authoring',
            'courses' => $courses,
            'quizzesByCourse' => $quizzesByCourse,
        ]);
    }

    public function storeQuiz(Request $request): void
    {
        $this->requireInstructor();

        $courseId = Sanitizer::int($request->input('course_id'));
        $title = Sanitizer::string($request->input('title'));
        $description = Sanitizer::string($request->input('description'));

        if (!$this->ownsCourse($courseId)) {
            http_response_code(403);
            exit('Forbidden.');
        }

        $validator = (new Validator(['title' => $title, 'course_id' => $courseId]))
            ->required('title')->max('title', 180);
        if ($validator->fails()) {
            Flash::set('danger', 'Please provide a title.');
            $this->redirect('/teach/quizzes');
        }

        $quizId = Quiz::create([
            'course_id' => $courseId,
            'title' => $title,
            'description' => $description,
        ]);

        $course = Course::find($courseId);
        ApprovalRequest::create(
            ApprovalRequest::ACTION_QUIZ_CREATE,
            $quizId,
            (int) Session::get('user_id'),
            [
                'title' => $title,
                'course_title' => (string) ($course['title'] ?? ''),
                'course_id' => $courseId,
            ]
        );

        Flash::set('info', 'Quiz submitted for admin approval.');
        $this->redirect('/teach/quizzes');
    }

    public function show(Request $request, string $id): void
    {
        $this->requireInstructor();
        $quiz = $this->ownsQuiz((int) $id);
        if (!$quiz) {
            http_response_code(403);
            exit('Forbidden.');
        }

        $this->view('teach/quiz_edit', [
            'title' => 'Edit quiz',
            'quiz' => $quiz,
            'questions' => Quiz::questions((int) $id),
        ]);
    }

    public function addQuestion(Request $request, string $id): void
    {
        $this->requireInstructor();
        $quiz = $this->ownsQuiz((int) $id);
        if (!$quiz) {
            http_response_code(403);
            exit('Forbidden.');
        }

        $data = [
            'question' => Sanitizer::string($request->input('question')),
            'option_a' => Sanitizer::string($request->input('option_a')),
            'option_b' => Sanitizer::string($request->input('option_b')),
            'option_c' => Sanitizer::string($request->input('option_c')),
            'option_d' => Sanitizer::string($request->input('option_d')),
            'correct_option' => strtoupper(Sanitizer::string($request->input('correct_option'))),
        ];

        $validator = (new Validator($data))
            ->required('question')
            ->required('option_a')
            ->required('option_b')
            ->required('option_c')
            ->required('option_d');

        if ($validator->fails() || !in_array($data['correct_option'], ['A', 'B', 'C', 'D'], true)) {
            Flash::set('danger', 'Please complete all fields and select a correct option.');
            $this->redirect('/teach/quizzes/' . (int) $id);
        }

        Quiz::addQuestion((int) $id, $data);
        Flash::set('success', 'Question added.');
        $this->redirect('/teach/quizzes/' . (int) $id);
    }

    public function deleteQuiz(Request $request, string $id): void
    {
        $this->requireInstructor();
        $quiz = $this->ownsQuiz((int) $id);
        if (!$quiz) {
            http_response_code(403);
            exit('Forbidden.');
        }

        Quiz::delete((int) $id);
        Flash::set('success', 'Quiz deleted.');
        $this->redirect('/teach/quizzes');
    }

    public function deleteQuestion(Request $request, string $quizId, string $questionId): void
    {
        $this->requireInstructor();
        $quiz = $this->ownsQuiz((int) $quizId);
        if (!$quiz) {
            http_response_code(403);
            exit('Forbidden.');
        }

        \App\Core\Database::connection()
            ->prepare('DELETE FROM quiz_questions WHERE id = :id AND quiz_id = :quiz_id')
            ->execute(['id' => (int) $questionId, 'quiz_id' => (int) $quizId]);

        Flash::set('success', 'Question deleted.');
        $this->redirect('/teach/quizzes/' . (int) $quizId);
    }
}