<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Security\Csrf;

final class CsrfMiddleware
{
    public function handle(Request $request): void
    {
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $token = $request->input('_csrf');
            if (!Csrf::verify(is_string($token) ? $token : null)) {
                http_response_code(403);
                header('Content-Type: text/plain; charset=utf-8');
                exit('CSRF token mismatch.');
            }
        }
    }
}