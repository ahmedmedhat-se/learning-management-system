<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $view, array $data = []): void
    {
        $viewFile = App::basePath('views/' . $view . '.php');
        if (!is_file($viewFile)) {
            http_response_code(500);
            exit('View not found.');
        }

        $data['title'] = $data['title'] ?? App::config('app.name', 'LMS');

        $content = self::capture($viewFile, $data);

        $layout = App::basePath('views/layouts/app.php');
        if (is_file($layout)) {
            $layoutData = [
                'title' => $data['title'],
                'content' => $content,
            ];
            extract($layoutData, EXTR_SKIP);
            require $layout;
        } else {
            echo $content;
        }
    }

    private static function capture(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    public static function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function e(mixed $value): string
    {
        return self::escape($value);
    }
}