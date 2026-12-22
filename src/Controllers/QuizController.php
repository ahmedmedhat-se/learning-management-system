<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\Attempt;
use App\Models\Quiz;
use App\Security\Sanitizer;

final class QuizController extends Controller
{
    public function show(Request $request, string $id): void
    {
        $quiz = Quiz::find((int) $id);
        if (!$quiz) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Quiz not found']);
            return;
        }

        $this->view('quizzes/show', [
            'title' => $quiz['title'],
            'quiz' => $quiz,
            'questions' => Quiz::questions((int) $quiz['id']),
        ]);
    }

    public function submit(Request $request, string $id): void
    {
        $quiz = Quiz::find((int) $id);
        if (!$quiz) {
            http_response_code(404);
            exit('Quiz not found.');
        }

        $questions = Quiz::questions((int) $quiz['id']);
        $answers = $request->input('answers', []);
        $score = 0;

        foreach ($questions as $question) {
            $qid = (int) $question['id'];
            $given = Sanitizer::string($answers[$qid] ?? '');
            if ($given !== '' && $given === $question['correct_option']) {
                $score++;
            }
        }

        $attemptId = Attempt::create([
            'quiz_id' => (int) $quiz['id'],
            'user_id' => (int) Session::get('user_id'),
            'score' => $score,
            'total' => count($questions),
        ]);

        $this->redirect('/quizzes/' . (int) $quiz['id'] . '/result/' . $attemptId);
    }

    public function result(Request $request, string $id, string $attemptId): void
    {
        $attempt = Attempt::find((int) $attemptId);
        if (!$attempt) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Attempt not found']);
            return;
        }
        $this->view('quizzes/result', [
            'title' => 'Quiz Result',
            'attempt' => $attempt,
        ]);
    }
}