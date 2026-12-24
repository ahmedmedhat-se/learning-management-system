<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Role;
use App\Core\Session;
use App\Models\Attempt;
use App\Models\Enrollment;

final class DashboardController extends Controller
{
    public function index(Request $request): void
    {
        if (Session::get('user_status') !== Role::STATUS_ACTIVE) {
            $this->redirect('/pending');
        }

        $userId = (int) Session::get('user_id');
        $role = (string) Session::get('user_role', Role::STUDENT);

        $enrollments = [];
        if ($role === Role::STUDENT) {
            $enrollments = Enrollment::approvedForUser($userId);
        }

        $this->view('dashboard/index', [
            'title' => 'Dashboard',
            'enrollments' => $enrollments,
            'attempts' => Attempt::forUser($userId),
        ]);
    }
}