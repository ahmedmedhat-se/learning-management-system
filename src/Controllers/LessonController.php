<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\Lesson;

final class LessonController extends Controller
{
    public function show(Request $request, string $id): void
    {
        $lesson = Lesson::find((int) $id);
        if (!$lesson) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Lesson not found']);
            return;
        }
        $this->view('lessons/show', [
            'title' => $lesson['title'],
            'lesson' => $lesson,
        ]);
    }
}