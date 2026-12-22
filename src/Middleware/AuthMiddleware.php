<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class AuthMiddleware
{
    public function handle(Request $request): void
    {
        if (!Session::get('user_id')) {
            Response::redirect(App::config('app.url') . '/login');
        }
    }
}