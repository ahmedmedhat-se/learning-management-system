<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\CourseStatus;
use App\Core\Database;
use App\Core\Request;
use App\Core\Role;
use App\Core\Session;
use App\Models\ApprovalRequest;
use App\Models\Course;
use App\Models\CourseAssistant;
use App\Models\Enrollment;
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

        $userPage = max(1, (int) $request->input('user_page', 1));
        $coursePage = max(1, (int) $request->input('course_page', 1));
        $perPage = 20;

        $userTotal = User::countWithStatus($filter);
        $courseTotal = Course::countForAdmin($courseFilter);

        $userPager = new \App\Support\Paginator($userTotal, $userPage, $perPage);
        $coursePager = new \App\Support\Paginator($courseTotal, $coursePage, $perPage);

        $this->view('admin/users', [
            'title' => 'Administration',
            'filter' => $filter,
            'users' => User::allWithStatusPaginated($filter, $perPage, $userPager->offset()),
            'userPager' => $userPager,
            'courses' => Course::allForAdminPaginated($courseFilter, $perPage, $coursePager->offset()),
            'coursePager' => $coursePager,
            'courseFilter' => $courseFilter,
        ]);
    }

    public function approvals(Request $request): void
    {
        $actionType = $request->input('type', '');
        $actionType = is_string($actionType) && in_array($actionType, ApprovalRequest::ALL_ACTIONS, true)
            ? $actionType
            : '';

        $this->view('admin/approvals', [
            'title' => 'Approval queue',
            'requests' => ApprovalRequest::pending($actionType),
            'counts' => ApprovalRequest::pendingCountByType(),
            'filter' => $actionType,
            'recentDecided' => ApprovalRequest::recentDecided(30),
        ]);
    }

    public function approveRequest(Request $request, string $id): void
    {
        $req = ApprovalRequest::findPending((int) $id);
        if (!$req) {
            Flash::set('danger', 'Request not found or already reviewed.');
            $this->redirect('/admin/approvals');
        }

        $actorId = (int) Session::get('user_id');

        if (!$this->applyApproval($req)) {
            Flash::set('danger', 'Could not apply the approved action.');
            $this->redirect('/admin/approvals');
        }

        ApprovalRequest::markApproved((int) $id, $actorId);
        Flash::set('success', 'Request approved and applied.');
        $this->redirect('/admin/approvals');
    }

    public function rejectRequest(Request $request, string $id): void
    {
        $req = ApprovalRequest::findPending((int) $id);
        if (!$req) {
            Flash::set('danger', 'Request not found or already reviewed.');
            $this->redirect('/admin/approvals');
        }

        $actorId = (int) Session::get('user_id');

        $this->revertRejection($req);

        ApprovalRequest::markRejected((int) $id, $actorId);
        Flash::set('success', 'Request rejected.');
        $this->redirect('/admin/approvals');
    }

    public function assistants(Request $request): void
    {
        $this->view('admin/assistants', [
            'title' => 'Teacher Assistants',
            'assignments' => CourseAssistant::allAssignments(),
            'assistants' => CourseAssistant::assistantsAvailable(),
            'courses' => Course::allForAdmin('approved'),
        ]);
    }

    public function assignAssistant(Request $request): void
    {
        $actorId = (int) Session::get('user_id');
        $courseId = Sanitizer::int($request->input('course_id'));
        $assistantId = Sanitizer::int($request->input('assistant_id'));

        $course = Course::find($courseId);
        $assistant = User::find($assistantId);

        if (!$course) {
            Flash::set('danger', 'Course not found.');
            $this->redirect('/admin/assistants');
        }

        if (!$assistant || $assistant['role'] !== Role::TEACHER_ASSISTANT) {
            Flash::set('danger', 'Selected user is not a teacher assistant.');
            $this->redirect('/admin/assistants');
        }

        if ($course['status'] !== CourseStatus::APPROVED) {
            Flash::set('danger', 'Only approved courses can have assistants assigned.');
            $this->redirect('/admin/assistants');
        }

        if (CourseAssistant::assign($courseId, $assistantId, $actorId)) {
            Flash::set('success', 'Assistant assigned to course.');
        } else {
            Flash::set('info', 'Assistant is already assigned to this course.');
        }
        $this->redirect('/admin/assistants');
    }

    public function removeAssistant(Request $request, string $courseId, string $assistantId): void
    {
        if (CourseAssistant::remove((int) $courseId, (int) $assistantId)) {
            Flash::set('success', 'Assistant removed from course.');
        } else {
            Flash::set('danger', 'Could not remove assignment.');
        }
        $this->redirect('/admin/assistants');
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

    public function unlockUser(Request $request, string $id): void
    {
        $user = User::find((int) $id);
        if (!$user) {
            Flash::set('danger', 'User not found.');
            $this->redirect('/admin');
        }

        Database::connection()
            ->prepare('DELETE FROM login_attempts WHERE email = :email')
            ->execute(['email' => strtolower((string) $user['email'])]);

        Flash::set('success', 'Login attempts cleared for ' . $user['name'] . '.');
        $this->redirect('/admin');
    }

    public function auditLog(Request $request): void
    {
        $entries = Database::connection()
            ->query(
                'SELECT a.*, u.name AS target_name, u.email AS target_email, c.name AS actor_name
                 FROM role_audit a
                 JOIN users u ON u.id = a.user_id
                 JOIN users c ON c.id = a.changed_by
                 ORDER BY a.created_at DESC
                 LIMIT 200'
            )
            ->fetchAll();

        $this->view('admin/audit', [
            'title' => 'Audit log',
            'entries' => $entries,
        ]);
    }

    private function applyApproval(array $req): bool
    {
        $type = (string) $req['action_type'];
        $entityId = (int) $req['entity_id'];
        $actorId = (int) Session::get('user_id');

        switch ($type) {
            case ApprovalRequest::ACTION_ENROLLMENT:
                return Enrollment::approve($entityId, $actorId);

            case ApprovalRequest::ACTION_COURSE_CREATE:
            case ApprovalRequest::ACTION_COURSE_EDIT:
                return Course::approve($entityId, $actorId);

            case ApprovalRequest::ACTION_LESSON_CREATE:
                return Database::connection()
                    ->prepare('UPDATE lessons SET status = "published" WHERE id = :id')
                    ->execute(['id' => $entityId]);

            case ApprovalRequest::ACTION_QUIZ_CREATE:
                return Database::connection()
                    ->prepare('UPDATE quizzes SET status = "approved" WHERE id = :id')
                    ->execute(['id' => $entityId]);

            case ApprovalRequest::ACTION_MATERIAL_UPLOAD:
                return Database::connection()
                    ->prepare('UPDATE course_materials SET status = "approved" WHERE id = :id')
                    ->execute(['id' => $entityId]);

            case ApprovalRequest::ACTION_NAME_CHANGE:
                return User::approveNameChange($entityId, $actorId);

            default:
                return false;
        }
    }

    private function revertRejection(array $req): void
    {
        $type = (string) $req['action_type'];
        $entityId = (int) $req['entity_id'];
        $actorId = (int) Session::get('user_id');

        switch ($type) {
            case ApprovalRequest::ACTION_ENROLLMENT:
                Enrollment::reject($entityId, $actorId);
                break;

            case ApprovalRequest::ACTION_COURSE_CREATE:
            case ApprovalRequest::ACTION_COURSE_EDIT:
                Course::reject($entityId, $actorId);
                break;

            case ApprovalRequest::ACTION_LESSON_CREATE:
                Database::connection()
                    ->prepare('UPDATE lessons SET status = "rejected" WHERE id = :id')
                    ->execute(['id' => $entityId]);
                break;

            case ApprovalRequest::ACTION_QUIZ_CREATE:
                Database::connection()
                    ->prepare('UPDATE quizzes SET status = "rejected" WHERE id = :id')
                    ->execute(['id' => $entityId]);
                break;

            case ApprovalRequest::ACTION_MATERIAL_UPLOAD:
                Database::connection()
                    ->prepare('UPDATE course_materials SET status = "rejected" WHERE id = :id')
                    ->execute(['id' => $entityId]);
                break;

            case ApprovalRequest::ACTION_NAME_CHANGE:
                User::rejectNameChange($entityId, $actorId);
                break;
        }
    }
}