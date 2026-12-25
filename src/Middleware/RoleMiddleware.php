<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Core\Role;
use App\Core\Session;
use App\Core\View;
use App\Models\User;

final class RoleMiddleware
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