<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\CourseStatus;
use App\Core\Role;
use App\Core\Session;
use App\Core\View;
use App\Security\Csrf;

$users = $users ?? [];
$courses = $courses ?? [];
$filter = isset($filter) && is_string($filter) ? $filter : '';
$courseFilter = isset($courseFilter) && is_string($courseFilter) ? $courseFilter : '';
$userPager = $userPager ?? null;
$coursePager = $coursePager ?? null;
$link = static fn(string $path): string => App::url($path);
$currentUserId = (int) Session::get('user_id');

$userQuery = isset($_GET['user_q']) && is_string($_GET['user_q']) ? trim($_GET['user_q']) : '';
$courseQuery = isset($_GET['course_q']) && is_string($_GET['course_q']) ? trim($_GET['course_q']) : '';

if ($userQuery !== '') {
    $users = array_values(array_filter($users, static function (array $u) use ($userQuery): bool {
        $needle = strtolower($userQuery);
        return str_contains(strtolower((string) ($u['name'] ?? '')), $needle)
            || str_contains(strtolower((string) ($u['email'] ?? '')), $needle);
    }));
}
if ($courseQuery !== '') {
    $courses = array_values(array_filter($courses, static function (array $c) use ($courseQuery): bool {
        $needle = strtolower($courseQuery);
        return str_contains(strtolower((string) ($c['title'] ?? '')), $needle)
            || str_contains(strtolower((string) ($c['instructor'] ?? '')), $needle);
    }));
}

$pendingUsers = 0;
$pendingCourses = 0;
$activeUsers = 0;
$activeCourses = 0;
foreach ($users as $u) {
    $s = $u['status'] ?? '';
    if ($s === 'pending') $pendingUsers++;
    if ($s === 'active') $activeUsers++;
}
foreach ($courses as $c) {
    $s = $c['status'] ?? '';
    if ($s === CourseStatus::PENDING) $pendingCourses++;
    if ($s === CourseStatus::APPROVED) $activeCourses++;
}

$userTabs = ['' => 'All', 'pending' => 'Pending', 'active' => 'Active', 'suspended' => 'Suspended'];
$courseTabs = ['' => 'All', CourseStatus::PENDING => 'Pending', CourseStatus::APPROVED => 'Approved', CourseStatus::REJECTED => 'Rejected'];
?>
<header class="lms-admin-header">
    <div>
        <p class="lms-admin-eyebrow">Administration</p>
        <h1 class="lms-admin-title">Users &amp; courses</h1>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <?php if ($pendingUsers > 0): ?>
            <a class="lms-admin-alert" href="<?= View::escape($link('/admin?status=pending')) ?>">
                <i class="bi bi-bell-fill" aria-hidden="true"></i><?= $pendingUsers ?> user<?= $pendingUsers === 1 ? '' : 's' ?> pending
            </a>
        <?php endif; ?>
        <?php if ($pendingCourses > 0): ?>
            <a class="lms-admin-alert lms-admin-alert-info" href="<?= View::escape($link('/admin?course_status=pending')) ?>">
                <i class="bi bi-journal-check" aria-hidden="true"></i><?= $pendingCourses ?> course<?= $pendingCourses === 1 ? '' : 's' ?> pending
            </a>
        <?php endif; ?>
        <a class="lms-admin-alert lms-admin-alert-info" href="<?= View::escape($link('/admin/assistants')) ?>">
            <i class="bi bi-people-fill" aria-hidden="true"></i>Teacher assistants
        </a>
        <a class="lms-admin-alert lms-admin-alert-info" href="<?= View::escape($link('/admin/audit')) ?>">
            <i class="bi bi-clock-history" aria-hidden="true"></i>Audit log
        </a>
    </div>
</header>

<div class="lms-admin-sections">
    <section class="lms-admin-section">
        <h2 class="lms-admin-section-title">Users</h2>

        <nav class="lms-admin-tabs" aria-label="User filters">
            <?php foreach ($userTabs as $key => $label): ?>
                <a class="lms-admin-tab<?= $filter === $key ? ' active' : '' ?>"
                   href="<?= View::escape($link('/admin' . ($key !== '' ? '?status=' . rawurlencode($key) : ''))) ?>"
                   <?= $filter === $key ? 'aria-current="page"' : '' ?>>
                    <?= View::escape($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <form method="get" action="<?= View::escape(rtrim((string) App::config('app.url', ''), '/')) ?>/index.php" class="lms-admin-search">
            <input type="hidden" name="route" value="/admin">
            <?php if ($filter !== ''): ?><input type="hidden" name="status" value="<?= View::escape($filter) ?>"><?php endif; ?>
            <div class="lms-search">
                <i class="bi bi-search lms-search-icon" aria-hidden="true"></i>
                <input class="lms-search-input" type="search" name="user_q"
                       value="<?= View::escape($userQuery) ?>" placeholder="Search by name or email" maxlength="120" aria-label="Search users">
            </div>
            <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search me-1"></i>Search</button>
            <?php if ($userQuery !== ''): ?>
                <a class="btn btn-link lms-clear" href="<?= View::escape($link('/admin' . ($filter !== '' ? '?status=' . rawurlencode($filter) : ''))) ?>">Clear</a>
            <?php endif; ?>
        </form>

        <div class="lms-panel">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">User</th>
                            <th scope="col">Email</th>
                            <th scope="col">Role</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="5" class="text-center text-body-secondary py-4">No users match this filter.</td></tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                                <?php
                                    $uid = (int) ($user['id'] ?? 0);
                                    $status = (string) ($user['status'] ?? 'pending');
                                    $role = (string) ($user['role'] ?? 'student');
                                    $name = (string) ($user['name'] ?? '');
                                    $email = (string) ($user['email'] ?? '');
                                    $pendingName = (string) ($user['pending_name'] ?? '');
                                    $isSelf = $uid === $currentUserId;
                                    $initials = mb_strtoupper(mb_substr($name ?: '?', 0, 1));
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="lms-admin-avatar" aria-hidden="true"><?= View::escape($initials) ?></span>
                                            <div>
                                                <div class="fw-semibold"><?= View::escape($name) ?></div>
                                                <?php if ($pendingName !== ''): ?>
                                                    <div class="small text-warning">requesting: <strong><?= View::escape($pendingName) ?></strong></div>
                                                <?php endif; ?>
                                                <div class="small text-body-secondary">#<?= $uid ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= View::escape($email) ?></td>
                                    <td>
                                        <?php if ($status === 'pending'): ?>
                                            <form method="post" action="<?= View::escape($link('/admin/users/' . $uid . '/approve')) ?>" class="lms-admin-inline-form">
                                                <?= Csrf::field() ?>
                                                <select name="role" class="lms-select lms-select-sm" aria-label="Assign role">
                                                    <option value="student">Student</option>
                                                    <option value="teacher_assistant">Teacher Assistant</option>
                                                    <option value="instructor">Instructor</option>
                                                    <option value="admin">Admin</option>
                                                </select>
                                                <button class="btn btn-sm btn-primary" type="submit">Approve</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="post" action="<?= View::escape($link('/admin/users/' . $uid . '/role')) ?>" class="lms-admin-inline-form">
                                                <?= Csrf::field() ?>
                                                <select name="role" class="lms-select lms-select-sm" aria-label="Change role" <?= $isSelf ? 'disabled' : '' ?>>
                                                    <?php foreach (Role::ALL as $r): ?>
                                                        <option value="<?= View::escape($r) ?>" <?= $role === $r ? 'selected' : '' ?>>
                                                            <?= View::escape(Role::label($r)) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <?php if (!$isSelf): ?>
                                                    <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                                                <?php endif; ?>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php $statusClass = $status === 'active' ? 'live' : ($status === 'suspended' ? 'suspended' : 'draft'); ?>
                                        <span class="lms-status lms-status-<?= $statusClass ?>">
                                            <span class="lms-status-dot" aria-hidden="true"></span>
                                            <?= View::escape(ucfirst($status)) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                                            <?php if ($pendingName !== ''): ?>
                                                <form method="post" action="<?= View::escape($link('/admin/users/' . $uid . '/name/approve')) ?>" class="d-inline">
                                                    <?= Csrf::field() ?>
                                                    <button class="btn btn-sm btn-outline-success" type="submit" title="Approve name change" aria-label="Approve name change for <?= View::escape($name) ?>">
                                                        <i class="bi bi-person-check" aria-hidden="true"></i>
                                                    </button>
                                                </form>
                                                <form method="post" action="<?= View::escape($link('/admin/users/' . $uid . '/name/reject')) ?>" class="d-inline">
                                                    <?= Csrf::field() ?>
                                                    <button class="btn btn-sm btn-outline-warning" type="submit" title="Reject name change" aria-label="Reject name change for <?= View::escape($name) ?>">
                                                        <i class="bi bi-person-x" aria-hidden="true"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <form method="post" action="<?= View::escape($link('/admin/users/' . $uid . '/unlock')) ?>" class="d-inline">
                                                <?= Csrf::field() ?>
                                                <button class="btn btn-sm btn-outline-secondary" type="submit" title="Clear login attempts" aria-label="Unlock <?= View::escape($name) ?>">
                                                    <i class="bi bi-unlock" aria-hidden="true"></i>
                                                </button>
                                            </form>

                                            <?php if (!$isSelf && $status !== 'pending'): ?>
                                                <?php if ($status === 'active'): ?>
                                                    <form method="post" action="<?= View::escape($link('/admin/users/' . $uid . '/status')) ?>" class="d-inline">
                                                        <?= Csrf::field() ?>
                                                        <input type="hidden" name="status" value="suspended">
                                                        <button class="btn btn-sm btn-outline-danger" type="submit" title="Suspend" aria-label="Suspend <?= View::escape($name) ?>">
                                                            <i class="bi bi-slash-circle" aria-hidden="true"></i>
                                                        </button>
                                                    </form>
                                                <?php elseif ($status === 'suspended'): ?>
                                                    <form method="post" action="<?= View::escape($link('/admin/users/' . $uid . '/status')) ?>" class="d-inline">
                                                        <?= Csrf::field() ?>
                                                        <input type="hidden" name="status" value="active">
                                                        <button class="btn btn-sm btn-outline-success" type="submit" title="Reactivate" aria-label="Reactivate <?= View::escape($name) ?>">
                                                            <i class="bi bi-check-circle" aria-hidden="true"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($userPager && $userQuery === ''): ?>
                <div class="lms-pagination-wrap">
                    <?php
                    $pager = $userPager;
                    $baseParams = array_filter(['status' => $filter], static fn($v) => $v !== '');
                    $route = '/admin';
                    $pageParam = 'user_page';
                    require App::basePath('views/partials/pagination.php');
                    ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="lms-admin-section">
        <h2 class="lms-admin-section-title">Courses</h2>

        <nav class="lms-admin-tabs" aria-label="Course filters">
            <?php foreach ($courseTabs as $key => $label): ?>
                <a class="lms-admin-tab<?= $courseFilter === $key ? ' active' : '' ?>"
                   href="<?= View::escape($link('/admin' . ($key !== '' ? '?course_status=' . rawurlencode($key) : ''))) ?>"
                   <?= $courseFilter === $key ? 'aria-current="page"' : '' ?>>
                    <?= View::escape($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <form method="get" action="<?= View::escape(rtrim((string) App::config('app.url', ''), '/')) ?>/index.php" class="lms-admin-search">
            <input type="hidden" name="route" value="/admin">
            <?php if ($courseFilter !== ''): ?><input type="hidden" name="course_status" value="<?= View::escape($courseFilter) ?>"><?php endif; ?>
            <div class="lms-search">
                <i class="bi bi-search lms-search-icon" aria-hidden="true"></i>
                <input class="lms-search-input" type="search" name="course_q"
                       value="<?= View::escape($courseQuery) ?>" placeholder="Search by title or instructor" maxlength="120" aria-label="Search courses">
            </div>
            <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search me-1"></i>Search</button>
            <?php if ($courseQuery !== ''): ?>
                <a class="btn btn-link lms-clear" href="<?= View::escape($link('/admin' . ($courseFilter !== '' ? '?course_status=' . rawurlencode($courseFilter) : ''))) ?>">Clear</a>
            <?php endif; ?>
        </form>

        <div class="lms-panel">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Course</th>
                            <th scope="col">Instructor</th>
                            <th scope="col">Status</th>
                            <th scope="col">Published</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($courses)): ?>
                            <tr><td colspan="5" class="text-center text-body-secondary py-4">No courses match this filter.</td></tr>
                        <?php else: ?>
                            <?php foreach ($courses as $course): ?>
                                <?php
                                    $cid = (int) ($course['id'] ?? 0);
                                    $status = (string) ($course['status'] ?? CourseStatus::PENDING);
                                    $title = (string) ($course['title'] ?? '');
                                    $instructor = (string) ($course['instructor'] ?? '');
                                    $published = (int) ($course['published'] ?? 0) === 1;
                                    $statusClass = match ($status) {
                                        CourseStatus::APPROVED => 'live',
                                        CourseStatus::REJECTED => 'suspended',
                                        default => 'draft',
                                    };
                                ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= View::escape($title) ?></div>
                                        <div class="small text-body-secondary">#<?= $cid ?></div>
                                    </td>
                                    <td><?= View::escape($instructor) ?></td>
                                    <td>
                                        <span class="lms-status lms-status-<?= $statusClass ?>">
                                            <span class="lms-status-dot" aria-hidden="true"></span>
                                            <?= View::escape(ucfirst($status)) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($published): ?>
                                            <span class="badge text-bg-success">Live</span>
                                        <?php else: ?>
                                            <span class="badge text-bg-secondary">Draft</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                                            <a class="btn btn-sm btn-outline-secondary" href="<?= View::escape($link('/courses/' . $cid)) ?>" title="Preview">
                                                <i class="bi bi-eye" aria-hidden="true"></i>
                                            </a>
                                            <?php if ($status === CourseStatus::PENDING): ?>
                                                <form method="post" action="<?= View::escape($link('/admin/courses/' . $cid . '/approve')) ?>" class="d-inline">
                                                    <?= Csrf::field() ?>
                                                    <button class="btn btn-sm btn-outline-success" type="submit" title="Approve course" aria-label="Approve course <?= View::escape($title) ?>">
                                                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                                    </button>
                                                </form>
                                                <form method="post" action="<?= View::escape($link('/admin/courses/' . $cid . '/reject')) ?>" class="d-inline">
                                                    <?= Csrf::field() ?>
                                                    <button class="btn btn-sm btn-outline-danger" type="submit" title="Reject course" aria-label="Reject course <?= View::escape($title) ?>">
                                                        <i class="bi bi-x-circle" aria-hidden="true"></i>
                                                    </button>
                                                </form>
                                            <?php elseif ($status === CourseStatus::APPROVED && !$published): ?>
                                                <span class="lms-chip"><i class="bi bi-clock"></i>Awaiting instructor publish</span>
                                            <?php elseif ($status === CourseStatus::REJECTED): ?>
                                                <form method="post" action="<?= View::escape($link('/admin/courses/' . $cid . '/approve')) ?>" class="d-inline">
                                                    <?= Csrf::field() ?>
                                                    <button class="btn btn-sm btn-outline-success" type="submit" title="Re-approve">
                                                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($coursePager && $courseQuery === ''): ?>
                <div class="lms-pagination-wrap">
                    <?php
                    $pager = $coursePager;
                    $baseParams = array_filter(['course_status' => $courseFilter], static fn($v) => $v !== '');
                    $route = '/admin';
                    $pageParam = 'course_page';
                    require App::basePath('views/partials/pagination.php');
                    ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>