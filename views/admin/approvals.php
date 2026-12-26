<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\View;
use App\Models\ApprovalRequest;
use App\Security\Csrf;

$requests = $requests ?? [];
$counts = $counts ?? [];
$filter = isset($filter) && is_string($filter) ? $filter : '';
$recentDecided = $recentDecided ?? [];
$link = static fn(string $path): string => App::url($path);

$query = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

if ($query !== '') {
    $needle = strtolower($query);
    $requests = array_values(array_filter($requests, static function (array $r) use ($needle): bool {
        return str_contains(strtolower((string) ($r['actor_name'] ?? '')), $needle)
            || str_contains(strtolower((string) ($r['actor_email'] ?? '')), $needle)
            || str_contains(strtolower(ApprovalRequest::describe($r)), $needle);
    }));
}

$tabs = [
    '' => 'All',
    ApprovalRequest::ACTION_ENROLLMENT => 'Enrollments',
    ApprovalRequest::ACTION_COURSE_CREATE => 'Courses',
    ApprovalRequest::ACTION_COURSE_EDIT => 'Course edits',
    ApprovalRequest::ACTION_LESSON_CREATE => 'Lessons',
    ApprovalRequest::ACTION_QUIZ_CREATE => 'Quizzes',
    ApprovalRequest::ACTION_MATERIAL_UPLOAD => 'Materials',
    ApprovalRequest::ACTION_NAME_CHANGE => 'Name changes',
];

$total = array_sum($counts);
?>
<header class="lms-admin-header">
    <div>
        <p class="lms-admin-eyebrow">Administration</p>
        <h1 class="lms-admin-title">Approval queue</h1>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="lms-admin-alert lms-admin-alert-info" href="<?= View::escape($link('/admin')) ?>">
            <i class="bi bi-people-fill" aria-hidden="true"></i>Users &amp; courses
        </a>
        <a class="lms-admin-alert lms-admin-alert-info" href="<?= View::escape($link('/admin/audit')) ?>">
            <i class="bi bi-clock-history" aria-hidden="true"></i>Audit log
        </a>
    </div>
</header>

<section class="lms-stats" aria-label="Pending approvals">
    <div class="lms-stat">
        <div class="lms-stat-icon lms-stat-icon-amber"><i class="bi bi-inbox" aria-hidden="true"></i></div>
        <div>
            <p class="lms-stat-label">Total pending</p>
            <p class="lms-stat-value stat-value"><?= (int) $total ?></p>
        </div>
    </div>
    <?php foreach ($counts as $type => $count): ?>
        <?php if ($count > 0): ?>
            <div class="lms-stat">
                <div class="lms-stat-icon lms-stat-icon-indigo"><i class="bi bi-tag" aria-hidden="true"></i></div>
                <div>
                    <p class="lms-stat-label"><?= View::escape(ucfirst(str_replace('_', ' ', $type))) ?></p>
                    <p class="lms-stat-value stat-value"><?= (int) $count ?></p>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</section>

<nav class="lms-admin-tabs" aria-label="Approval filters">
    <?php foreach ($tabs as $key => $label): ?>
        <a class="lms-admin-tab<?= $filter === $key ? ' active' : '' ?>"
           href="<?= View::escape($link('/admin/approvals' . ($key !== '' ? '?type=' . rawurlencode($key) : ''))) ?>"
           <?= $filter === $key ? 'aria-current="page"' : '' ?>>
            <?= View::escape($label) ?>
            <?php if ($key !== '' && !empty($counts[$key])): ?>
                <span class="badge text-bg-warning ms-1"><?= (int) $counts[$key] ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>

<form method="get" action="<?= View::escape(rtrim((string) App::config('app.url', ''), '/')) ?>/index.php" class="lms-admin-search">
    <input type="hidden" name="route" value="/admin/approvals">
    <?php if ($filter !== ''): ?><input type="hidden" name="type" value="<?= View::escape($filter) ?>"><?php endif; ?>
    <div class="lms-search">
        <i class="bi bi-search lms-search-icon" aria-hidden="true"></i>
        <input class="lms-search-input" type="search" name="q"
               value="<?= View::escape($query) ?>" placeholder="Search by actor or action" maxlength="120" aria-label="Search approval queue">
    </div>
    <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search me-1"></i>Search</button>
    <?php if ($query !== ''): ?>
        <a class="btn btn-link lms-clear" href="<?= View::escape($link('/admin/approvals' . ($filter !== '' ? '?type=' . rawurlencode($filter) : ''))) ?>">Clear</a>
    <?php endif; ?>
</form>

<div class="lms-panel">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">Action</th>
                    <th scope="col">Actor</th>
                    <th scope="col">Requested</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($requests)): ?>
                    <tr>
                        <td colspan="4" class="text-center text-body-secondary py-4">
                            No pending requests<?= $filter !== '' ? ' of this type' : '' ?><?= $query !== '' ? ' matching your search' : '' ?>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($requests as $req): ?>
                        <?php $rid = (int) $req['id']; ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= View::escape(ApprovalRequest::describe($req)) ?></div>
                                <div class="small text-body-secondary">
                                    <span class="lms-chip">
                                        <i class="bi bi-tag"></i><?= View::escape(ucfirst(str_replace('_', ' ', $req['action_type'] ?? ''))) ?>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= View::escape($req['actor_name'] ?? '') ?></div>
                                <div class="small text-body-secondary">
                                    <?= View::escape($req['actor_email'] ?? '') ?>
                                    · <span class="text-capitalize"><?= View::escape(str_replace('_', ' ', $req['actor_role'] ?? '')) ?></span>
                                </div>
                            </td>
                            <td class="small text-body-secondary"><?= View::escape($req['created_at'] ?? '') ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <form method="post"
                                          action="<?= View::escape($link('/admin/approvals/' . $rid . '/approve')) ?>"
                                          class="d-inline">
                                        <?= Csrf::field() ?>
                                        <button class="btn btn-sm btn-outline-success" type="submit" title="Approve">
                                            <i class="bi bi-check2" aria-hidden="true"></i>Approve
                                        </button>
                                    </form>
                                    <form method="post"
                                          action="<?= View::escape($link('/admin/approvals/' . $rid . '/reject')) ?>"
                                          class="d-inline" data-confirm="Reject this request?">
                                        <?= Csrf::field() ?>
                                        <button class="btn btn-sm btn-outline-danger" type="submit" title="Reject">
                                            <i class="bi bi-x" aria-hidden="true"></i>Reject
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (!empty($recentDecided)): ?>
    <div class="lms-panel mt-4">
        <h2 class="lms-panel-title">Recently decided</h2>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Action</th>
                        <th scope="col">Actor</th>
                        <th scope="col">Decision</th>
                        <th scope="col">Reviewed by</th>
                        <th scope="col">When</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentDecided as $d): ?>
                        <?php $status = (string) ($d['status'] ?? ''); ?>
                        <tr>
                            <td><?= View::escape(ApprovalRequest::describe($d)) ?></td>
                            <td><?= View::escape($d['actor_name'] ?? '') ?></td>
                            <td>
                                <span class="lms-status lms-status-<?= $status === 'approved' ? 'live' : 'suspended' ?>">
                                    <span class="lms-status-dot" aria-hidden="true"></span>
                                    <?= View::escape(ucfirst($status)) ?>
                                </span>
                            </td>
                            <td><?= View::escape($d['reviewer_name'] ?? '—') ?></td>
                            <td class="small text-body-secondary"><?= View::escape($d['reviewed_at'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>