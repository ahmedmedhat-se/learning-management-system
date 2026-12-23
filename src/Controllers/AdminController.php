<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\CourseStatus;
use App\Core\Request;
use App\Core\Role;
use App\Core\Session;
use App\Models\Course;
use App\Models\User;
use App\Security\Sanitizer;
use App\Support\Flash;

final class AdminController extends Controller
{
    public function index(Request $request): void
    {
        $filter = $request->input('status', '');
        $filter = is_string($filter) && in_array($filter, Role::ALL_STATUSES, true) ? $filter : '';

        $courseFilter = $request->input('course_status', '');
        $courseFilter = is_string($courseFilter) && CourseStatus::is($courseFilter) ? $courseFilter : '';

        $this->view('admin/users', [
            'title' => 'Administration',
            'filter' => $filter,
            'users' => User::allWithStatus($filter),
            'courses' => Course::allForAdmin($courseFilter),
            'courseFilter' => $courseFilter,
        ]);
    }

    public function approve(Request $request, string $id): void
    {
        $actorId = (int) Session::get('user_id');
        $role = Sanitizer::string($request->input('role', Role::STUDENT));

        if (!Role::is($role)) {
            Flash::set('danger', 'Invalid role.');
            $this->redirect('/admin');
        }

        if (!User::approve((int) $id, $role, $actorId)) {
            Flash::set('danger', 'Could not approve user.');
            $this->redirect('/admin');
        }

        Flash::set('success', 'User approved as ' . Role::label($role) . '.');
        $this->redirect('/admin');
    }

    public function changeRole(Request $request, string $id): void
    {
        $actorId = (int) Session::get('user_id');
        $role = Sanitizer::string($request->input('role', Role::STUDENT));

        if (!Role::is($role)) {
            Flash::set('danger', 'Invalid role.');
            $this->redirect('/admin');
        }

        if ((int) $id === $actorId && $role !== Role::ADMIN) {
            Flash::set('danger', 'You cannot demote your own admin account.');
            $this->redirect('/admin');
        }

        if (!User::changeRole((int) $id, $role, $actorId)) {
            Flash::set('danger', 'Could not change role.');
            $this->redirect('/admin');
        }

        Flash::set('success', 'Role updated to ' . Role::label($role) . '.');
        $this->redirect('/admin');
    }

    public function setStatus(Request $request, string $id): void
    {
        $actorId = (int) Session::get('user_id');
        $status = Sanitizer::string($request->input('status', Role::STATUS_ACTIVE));

        if (!in_array($status, Role::ALL_STATUSES, true)) {
            Flash::set('danger', 'Invalid status.');
            $this->redirect('/admin');
        }

        if ((int) $id === $actorId) {
            Flash::set('danger', 'You cannot change your own status.');
            $this->redirect('/admin');
        }

        if (!User::setStatus((int) $id, $status, $actorId)) {
            Flash::set('danger', 'Could not update status.');
            $this->redirect('/admin');
        }

        Flash::set('success', 'Status updated to ' . ucfirst($status) . '.');
        $this->redirect('/admin');
    }

    public function approveName(Request $request, string $id): void
    {
        $actorId = (int) Session::get('user_id');
        if (!User::approveNameChange((int) $id, $actorId)) {
            Flash::set('danger', 'Could not approve name change.');
            $this->redirect('/admin');
        }
        Flash::set('success', 'Name change approved.');
        $this->redirect('/admin');
    }

    public function rejectName(Request $request, string $id): void
    {
        $actorId = (int) Session::get('user_id');
        if (!User::rejectNameChange((int) $id, $actorId)) {
            Flash::set('danger', 'Could not reject name change.');
            $this->redirect('/admin');
        }
        Flash::set('success', 'Name change rejected.');
        $this->redirect('/admin');
    }

    public function approveCourse(Request $request, string $id): void
    {
        $actorId = (int) Session::get('user_id');
        if (!Course::approve((int) $id, $actorId)) {
            Flash::set('danger', 'Could not approve course.');
            $this->redirect('/admin');
        }
        Flash::set('success', 'Course approved.');
        $this->redirect('/admin');
    }

    public function rejectCourse(Request $request, string $id): void
    {
        $actorId = (int) Session::get('user_id');
        if (!Course::reject((int) $id, $actorId)) {
            Flash::set('danger', 'Could not reject course.');
            $this->redirect('/admin');
        }
        Flash::set('success', 'Course rejected.');
        $this->redirect('/admin');
    }
}