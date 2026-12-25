<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Session;
use App\Core\View;
use App\Models\User;

$courses = $courses ?? [];
$pendingEnrollments = $pendingEnrollments ?? [];
$quizStats = $quizStats ?? [];
$link = static fn(string $path): string => App::url($path);

$userName = (string) (Session::get('user_name') ?? '');
$user = User::find((int) Session::get('user_id')) ?: [];
$avatarUrl = User::avatarUrl($user['avatar'] ?? null);
$initials = mb_strtoupper(mb_substr($userName ?: '?', 0, 1));

$totalCourses = count($courses);
$publishedCourses = 0;
foreach ($courses as $c) {
    if ((int) ($c['published'] ?? 0) === 1) $publishedCourses++;
}
$totalAttempts = 0;
foreach ($quizStats as $s) {
    $totalAttempts += $s['attempts'];
}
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
            <p class="lms-dash-eyebrow">Instructor dashboard</p>
            <h1 class="lms-dash-title"><?= View::escape($userName ?: 'Instructor') ?></h1>
        </div>
    </div>
    <div class="lms-dash-actions">
        <a class="btn btn-primary btn-sm" href="<?= View::escape($link('/teach')) ?>">
            <i class="bi bi-easel me-1"></i>Instructor Studio
        </a>
    </div>
</header>

<section class="lms-stats" aria-label="Instructor statistics">
    <div class="lms-stat">
        <div class="lms-stat-icon lms-stat-icon-indigo"><i class="bi bi-journal-bookmark"></i></div>
        <div>
            <p class="lms-stat-label">Your courses</p>
            <p class="lms-stat-value stat-value"><?= $totalCourses ?></p>
        </div>
    </div>
    <div class="lms-stat">
        <div class="lms-stat-icon lms-stat-icon-emerald"><i class="bi bi-broadcast"></i></div>
        <div>
            <p class="lms-stat-label">Published</p>
            <p class="lms-stat-value stat-value"><?= $publishedCourses ?></p>
        </div>
    </div>
    <div class="lms-stat">
        <div class="lms-stat-icon lms-stat-icon-amber"><i class="bi bi-person-plus"></i></div>
        <div>
            <p class="lms-stat-label">Pending enrollments</p>
            <p class="lms-stat-value stat-value"><?= count($pendingEnrollments) ?></p>
        </div>
    </div>
    <div class="lms-stat">
        <div class="lms-stat-icon lms-stat-icon-sky"><i class="bi bi-patch-question"></i></div>
        <div>
            <p class="lms-stat-label">Quiz attempts</p>
            <p class="lms-stat-value stat-value"><?= $totalAttempts ?></p>
        </div>
    </div>
</section>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="lms-panel h-100">
            <div class="lms-panel-header">
                <h2 class="lms-panel-title mb-0">Your courses</h2>
                <a class="lms-panel-link" href="<?= View::escape($link('/teach')) ?>">
                    Open studio<i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            <?php if (empty($courses)): ?>
                <div class="lms-empty">
                    <i class="bi bi-journal-x" aria-hidden="true"></i>
                    <p>You haven't created any courses yet.</p>
                    <a class="btn btn-primary btn-sm" href="<?= View::escape($link('/teach')) ?>">Create a course</a>
                </div>
            <?php else: ?>
                <ul class="lms-course-list">
                    <?php foreach ($courses as $course): ?>
                        <?php
                            $cid = (int) ($course['id'] ?? 0);
                            $stats = $quizStats[$cid] ?? ['attempts' => 0, 'avg_pct' => 0];
                        ?>
                        <li>
                            <a class="lms-course-item" href="<?= View::escape($link('/teach/courses/' . $cid . '/lessons')) ?>">
                                <span class="lms-course-badge" aria-hidden="true">
                                    <i class="bi bi-book"></i>
                                </span>
                                <span class="lms-course-text">
                                    <span class="lms-course-title"><?= View::escape($course['title'] ?? '') ?></span>
                                    <span class="lms-course-meta">
                                        <?= (int) ($course['published'] ?? 0) === 1 ? 'Published' : 'Draft' ?>
                                        · <?= $stats['attempts'] ?> attempt<?= $stats['attempts'] === 1 ? '' : 's' ?>
                                        <?php if ($stats['attempts'] > 0): ?>
                                            · avg <?= View::escape((string) $stats['avg_pct']) ?>%
                                        <?php endif; ?>
                                    </span>
                                </span>
                                <i class="bi bi-chevron-right lms-course-chevron" aria-hidden="true"></i>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="lms-panel h-100">
            <div class="lms-panel-header">
                <h2 class="lms-panel-title mb-0">Pending enrollment requests</h2>
                <a class="lms-panel-link" href="<?= View::escape($link('/enrollments')) ?>">
                    View all<i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            <?php if (empty($pendingEnrollments)): ?>
                <div class="lms-empty">
                    <i class="bi bi-inbox" aria-hidden="true"></i>
                    <p>No pending requests.</p>
                </div>
            <?php else: ?>
                <ul class="lms-attempt-list">
                    <?php foreach (array_slice($pendingEnrollments, 0, 5) as $e): ?>
                        <li class="lms-attempt-item">
                            <div>
                                <div class="lms-attempt-title"><?= View::escape($e['student_name'] ?? '') ?></div>
                                <div class="lms-attempt-meta"><?= View::escape($e['course_title'] ?? '') ?></div>
                            </div>
                            <span class="lms-chip">
                                <i class="bi bi-hourglass-split"></i>Pending
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>