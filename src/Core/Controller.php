<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function view(string $view, array $data = []): void
    {
        View::render($view, $data);
    }

    protected function redirect(string $path): never
    {
        Response::redirect(App::config('app.url') . $path);
    }

    protected function back(): never
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? App::config('app.url');
        Response::redirect($referer);
    }

    protected function json(mixed $data, int $status = 200): never
    {
        Response::json($data, $status);
    }
}