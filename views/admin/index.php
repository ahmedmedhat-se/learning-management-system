<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Session;
use App\Core\View;
use App\Security\Csrf;

$users = $users ?? [];
$courses = $courses ?? [];
$filter = $filter ?? '';
$appUrl = rtrim((string) App::config('app.url', ''), '/');
$link = static fn(string $path): string => $appUrl . '/index.php?route=' . rawurlencode('/' . ltrim($path, '/'));
$currentUserId = (int) Session::get('user_id');

$pendingCount = 0;
foreach ($users as $u) {
    if (($u['status'] ?? '') === 'pending') $pendingCount++;
}
?>
<header class="lms-admin-header">
    <div>
        <p class="lms-admin-eyebrow">Administration</p>
        <h1 class="lms-admin-title">Users &amp; roles</h1>
    </div>
    <?php if ($pendingCount > 0): ?>
        <div class="lms-admin-alert">
            <i class="bi bi-bell-fill" aria-hidden="true"></i>
            <?= $pendingCount ?> pending approval<?= $pendingCount === 1 ? '' : 's' ?>
        </div>
    <?php endif; ?>
</header>

<div class="lms-admin-tabs" role="tablist">
    <?php foreach (['' => 'All', 'pending' => 'Pending', 'active' => 'Active', 'suspended' => 'Suspended'] as $key => $label): ?>
        <a class="lms-admin-tab<?= $filter === $key ? ' active' : '' ?>"
           href="<?= View::escape($link('/admin' . ($key !== '' ? '?status=' . rawurlencode($key) : ''))) ?>"
           <?= $filter === $key ? 'aria-current="page"' : '' ?>>
            <?= View::escape($label) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="lms-panel">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">User</th>
                    <th scope="col">Email</th>
                    <th scope="col">Role</th>
                    <th scope="col">Status</th>
                    <th scope="col">Registered</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-body-secondary py-4">No users match this filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <?php
                            $uid = (int) ($user['id'] ?? 0);
                            $status = (string) ($user['status'] ?? 'pending');
                            $role = (string) ($user['role'] ?? 'student');
                            $isSelf = $uid === $currentUserId;
                            $initials = mb_strtoupper(mb_substr((string) ($user['name'] ?? '?'), 0, 1));
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="lms-admin-avatar" aria-hidden="true"><?= View::escape($initials) ?></span>
                                    <div>
                                        <div class="fw-semibold"><?= View::escape($user['name'] ?? '') ?></div>
                                        <div class="small text-body-secondary">#<?= $uid ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?= View::escape($user['email'] ?? '') ?></td>
                            <td>
                                <?php if ($status === 'pending'): ?>
                                    <form method="post" action="<?= View::escape($link('/admin/users/' . $uid . '/approve')) ?>" class="lms-admin-inline-form">
                                        <?= Csrf::field() ?>
                                        <select name="role" class="lms-select lms-select-sm" aria-label="Assign role">
                                            <option value="student">Student</option>
                                            <option value="instructor">Instructor</option>
                                            <option value="admin">Admin</option>
                                        </select>
                                        <button class="btn btn-sm btn-primary" type="submit">Approve</button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="<?= View::escape($link('/admin/users/' . $uid . '/role')) ?>" class="lms-admin-inline-form">
                                        <?= Csrf::field() ?>
                                        <select name="role" class="lms-select lms-select-sm" aria-label="Change role" <?= $isSelf ? 'disabled' : '' ?>>
                                            <?php foreach (['student', 'instructor', 'admin'] as $r): ?>
                                                <option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (!$isSelf): ?>
                                            <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                                        <?php endif; ?>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="lms-status lms-status-<?= $status === 'active' ? 'live' : ($status === 'suspended' ? 'suspended' : 'draft') ?>">
                                    <span class="lms-status-dot" aria-hidden="true"></span>
                                    <?= View::escape(ucfirst($status)) ?>
                                </span>
                            </td>
                            <td class="small text-body-secondary"><?= View::escape($user['created_at'] ?? '') ?></td>
                            <td class="text-end">
                                <?php if (!$isSelf && $status !== 'pending'): ?>
                                    <?php if ($status === 'active'): ?>
                                        <form method="post" action="<?= View::escape($link('/admin/users/' . $uid . '/status')) ?>" class="d-inline">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="status" value="suspended">
                                            <button class="btn btn-sm btn-outline-danger" type="submit" title="Suspend">
                                                <i class="bi bi-slash-circle" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    <?php elseif ($status === 'suspended'): ?>
                                        <form method="post" action="<?= View::escape($link('/admin/users/' . $uid . '/status')) ?>" class="d-inline">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="status" value="active">
                                            <button class="btn btn-sm btn-outline-success" type="submit" title="Reactivate">
                                                <i class="bi bi-check-circle" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>