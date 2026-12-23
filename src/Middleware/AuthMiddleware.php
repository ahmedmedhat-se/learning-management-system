<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Core\Role;
use App\Core\Session;

final class AuthMiddleware
{
    public function handle(Request $request): void
    {
        if (!Session::get('user_id')) {
            Response::redirect(App::config('app.url') . '/index.php?route=' . rawurlencode('/login'));
        }

        $allowedAlways = ['/logout', '/pending', '/profile'];
        $path = $request->path();

        if (in_array($path, $allowedAlways, true)) {
            return;
        }

        if (Session::get('user_status') !== Role::STATUS_ACTIVE) {
            Response::redirect(App::config('app.url') . '/index.php?route=' . rawurlencode('/pending'));
        }
    }
}