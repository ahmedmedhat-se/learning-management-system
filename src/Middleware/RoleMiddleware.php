<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Core\Role;
use App\Core\Session;
use App\Core\View;

final class RoleMiddleware
{
    public function handle(Request $request): void
    {
        if (!Session::get('user_id')) {
            Response::redirect(App::config('app.url') . '/index.php?route=' . rawurlencode('/login'));
        }

        $path = $request->path();
        if (in_array($path, ['/logout', '/pending'], true)) {
            return;
        }

        if (Session::get('user_status') !== Role::STATUS_ACTIVE) {
            Response::redirect(App::config('app.url') . '/index.php?route=' . rawurlencode('/pending'));
        }

        $allowed = $request->attribute('_roles', []);
        $role = (string) Session::get('user_role', Role::STUDENT);

        if (is_array($allowed) && !empty($allowed) && !in_array($role, $allowed, true)) {
            http_response_code(403);
            View::render('errors/error', [
                'title' => 'Forbidden',
                'code' => 403,
                'message' => 'You do not have permission to access this page.',
            ]);
            exit;
        }
    }
}