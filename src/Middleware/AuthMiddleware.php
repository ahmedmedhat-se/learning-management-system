<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Core\Role;
use App\Core\Session;
use App\Models\User;

final class AuthMiddleware
{
    public function handle(Request $request): void
    {
        $userId = (int) Session::get('user_id', 0);
        if ($userId === 0) {
            Response::redirect(App::config('app.url') . '/index.php?route=' . rawurlencode('/login'));
        }

        $timeout = (int) App::config('security.session_idle_timeout', 1800);
        $lastSeen = (int) Session::get('_last_seen', 0);
        $now = time();

        if ($lastSeen > 0 && ($now - $lastSeen) > $timeout) {
            Session::destroy();
            Response::redirect(App::config('app.url') . '/index.php?route=' . rawurlencode('/login'));
        }
        Session::set('_last_seen', $now);

        $user = User::find($userId);
        if (!$user) {
            Session::destroy();
            Response::redirect(App::config('app.url') . '/index.php?route=' . rawurlencode('/login'));
        }

        Session::set('user_name', (string) $user['name']);
        Session::set('user_role', (string) $user['role']);
        Session::set('user_status', (string) $user['status']);

        $path = $request->path();
        $exempt = ['/logout', '/pending', '/profile', '/verify-notice', '/verify-email', '/verify-email/resend'];
        if (in_array($path, $exempt, true)) {
            return;
        }

        if (Session::get('user_status') !== Role::STATUS_ACTIVE) {
            Response::redirect(App::config('app.url') . '/index.php?route=' . rawurlencode('/pending'));
        }
    }
}