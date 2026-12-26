<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\View;
use App\Security\Csrf;

final class CsrfMiddleware
{
    public function handle(Request $request): void
    {
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }

        $token = $request->input('_csrf');
        if (Csrf::verify(is_string($token) ? $token : null)) {
            return;
        }

        http_response_code(403);
        View::render('errors/error', [
            'title' => 'Session expired',
            'code' => 403,
            'message' => 'Your form session expired. Please go back and try again.',
        ]);
        exit;
    }
}