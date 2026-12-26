<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\View;

$entries = $entries ?? [];
$link = static fn(string $path): string => App::url($path);

$query = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$actionFilter = isset($_GET['action']) && is_string($_GET['action']) ? trim($_GET['action']) : '';

if ($query !== '') {
    $needle = strtolower($query);
    $entries = array_values(array_filter($entries, static function (array $e) use ($needle): bool {
        return str_contains(strtolower((string) ($e['target_name'] ?? '')), $needle)
            || str_contains(strtolower((string) ($e['target_email'] ?? '')), $needle)
            || str_contains(strtolower((string) ($e['actor_name'] ?? '')), $needle);
    }));
}

if ($actionFilter !== '') {
    $entries = array_values(array_filter($entries, static function (array $e) use ($actionFilter): bool {
        $roleChanged = ($e['old_role'] ?? '') !== ($e['new_role'] ?? '');
        $statusChanged = ($e['old_status'] ?? '') !== ($e['new_status'] ?? '');
        if ($actionFilter === 'role') return $roleChanged;
        if ($actionFilter === 'status') return $statusChanged;
        return true;
    }));
}
?>
<header class="lms-admin-header">
    <div>
        <p class="lms-admin-eyebrow">Administration</p>
        <h1 class="lms-admin-title">Audit log</h1>
        <p class="lms-admin-copy">Role and status changes across the platform.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= View::escape($link('/admin')) ?>">
        <i class="bi bi-arrow-left me-1"></i>Back to admin
    </a>
</header>

<form method="get" action="<?= View::escape(rtrim((string) App::config('app.url', ''), '/')) ?>/index.php" class="lms-admin-search">
    <input type="hidden" name="route" value="/admin/audit">
    <div class="lms-search">
        <i class="bi bi-search lms-search-icon" aria-hidden="true"></i>
        <input class="lms-search-input" type="search" name="q"
               value="<?= View::escape($query) ?>" placeholder="Search by user, email, or actor" maxlength="120" aria-label="Search audit log">
    </div>
    <select class="lms-select lms-select-sm" name="action" aria-label="Filter by change type">
        <option value="">All changes</option>
        <option value="role" <?= $actionFilter === 'role' ? 'selected' : '' ?>>Role changes</option>
        <option value="status" <?= $actionFilter === 'status' ? 'selected' : '' ?>>Status changes</option>
    </select>
    <button class="btn btn-outline-secondary" type="submit">
        <i class="bi bi-search me-1"></i>Search
    </button>
    <?php if ($query !== '' || $actionFilter !== ''): ?>
        <a class="btn btn-link lms-clear" href="<?= View::escape($link('/admin/audit')) ?>">Clear</a>
    <?php endif; ?>
</form>

<div class="lms-panel">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">When</th>
                    <th scope="col">Target</th>
                    <th scope="col">Changed by</th>
                    <th scope="col">Role</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($entries)): ?>
                    <tr><td colspan="5" class="text-center text-body-secondary py-4">No audit entries match your filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($entries as $e): ?>
                        <tr>
                            <td class="small text-body-secondary"><?= View::escape($e['created_at'] ?? '') ?></td>
                            <td>
                                <div class="fw-semibold"><?= View::escape($e['target_name'] ?? '') ?></div>
                                <div class="small text-body-secondary"><?= View::escape($e['target_email'] ?? '') ?></div>
                            </td>
                            <td><?= View::escape($e['actor_name'] ?? '') ?></td>
                            <td>
                                <?php if (($e['old_role'] ?? '') !== ($e['new_role'] ?? '')): ?>
                                    <span class="text-body-secondary"><?= View::escape($e['old_role'] ?? '—') ?></span>
                                    <i class="bi bi-arrow-right mx-1"></i>
                                    <strong><?= View::escape($e['new_role'] ?? '') ?></strong>
                                <?php else: ?>
                                    <span class="text-body-secondary">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (($e['old_status'] ?? '') !== ($e['new_status'] ?? '')): ?>
                                    <?php
                                        $newStatus = (string) ($e['new_status'] ?? '');
                                        $statusClass = $newStatus === 'active' ? 'live' : ($newStatus === 'suspended' ? 'suspended' : 'draft');
                                    ?>
                                    <span class="lms-status lms-status-<?= $statusClass ?>">
                                        <span class="lms-status-dot" aria-hidden="true"></span>
                                        <?= View::escape(ucfirst($newStatus)) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-body-secondary">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>