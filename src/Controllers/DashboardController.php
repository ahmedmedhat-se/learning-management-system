<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\Attempt;
use App\Models\Enrollment;

final class DashboardController extends Controller
{
    public function index(Request $request): void
    {
        if (Session::get('user_status') !== 'active') {
            $this->redirect('/pending');
        }

        $userId = (int) Session::get('user_id');
        $this->view('dashboard/index', [
            'title' => 'Dashboard',
            'enrollments' => Enrollment::forUser($userId),
            'attempts' => Attempt::forUser($userId),
        ]);
    }
}