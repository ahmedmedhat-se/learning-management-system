<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\Course;
use App\Models\User;

final class AdminController extends Controller
{
    public function index(Request $request): void
    {
        if (Session::get('user_role') !== 'admin') {
            http_response_code(403);
            exit('Forbidden.');
        }

        $this->view('admin/index', [
            'title' => 'Administration',
            'users' => User::all('id DESC'),
            'courses' => Course::all('id DESC'),
        ]);
    }
}