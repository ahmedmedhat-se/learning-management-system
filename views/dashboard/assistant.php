<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Session;
use App\Core\View;
use App\Models\User;

$courses = $courses ?? [];
$link = static fn(string $path): string => App::url($path);
$userName = (string) (Session::get('user_name') ?? '');
$user = User::find((int) Session::get('user_id')) ?: [];
$avatarUrl = User::avatarUrl($user['avatar'] ?? null);
$initials = mb_strtoupper(mb_substr($userName ?: '?', 0, 1));
?>
<header class="lms-dash-header">
    <div class="lms-dash-identity">
        <div class="lms-profile-avatar lms-profile-avatar-sm">
            <?php if ($avatarUrl): ?>
                <img src="<?= View::escape($avatarUrl) ?>" alt="Profile picture of <?= View::escape($userName) ?>">
            <?php else: ?>
                <span><?= View::escape($initials) ?></span>
            <?php endif; ?>
        </div>
        <div>
            <p class="lms-dash-eyebrow">Assistant dashboard</p>
            <h1 class="lms-dash-title"><?= View::escape($userName ?: 'Teacher Assistant') ?></h1>
        </div>
    </div>
    <div class="lms-dash-actions">
        <a class="btn btn-primary btn-sm" href="<?= View::escape($link('/assistant')) ?>">
            <i class="bi bi-cloud-upload me-1"></i>Assistant Studio
        </a>
    </div>
</header>

<section class="lms-stats" aria-label="Assistant statistics">
    <div class="lms-stat">
        <div class="lms-stat-icon lms-stat-icon-indigo"><i class="bi bi-journal-bookmark"></i></div>
        <div>
            <p class="lms-stat-label">Assigned courses</p>
            <p class="lms-stat-value stat-value"><?= count($courses) ?></p>
        </div>
    </div>
</section>

<div class="lms-panel">
    <div class="lms-panel-header">
        <h2 class="lms-panel-title mb-0">Your assigned courses</h2>
    </div>
    <?php if (empty($courses)): ?>
        <div class="lms-empty">
            <i class="bi bi-journal-x" aria-hidden="true"></i>
            <p>You aren't assigned to any courses yet. An admin must assign you.</p>
        </div>
    <?php else: ?>
        <ul class="lms-course-list">
            <?php foreach ($courses as $course): ?>
                <?php $cid = (int) ($course['id'] ?? 0); ?>
                <li>
                    <a class="lms-course-item" href="<?= View::escape($link('/courses/' . $cid)) ?>">
                        <span class="lms-course-badge" aria-hidden="true">
                            <i class="bi bi-book"></i>
                        </span>
                        <span class="lms-course-text">
                            <span class="lms-course-title"><?= View::escape($course['title'] ?? '') ?></span>
                            <span class="lms-course-meta"><?= View::escape($course['instructor'] ?? '') ?></span>
                        </span>
                        <i class="bi bi-chevron-right lms-course-chevron" aria-hidden="true"></i>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>