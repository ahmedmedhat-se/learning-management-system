<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Session;
use App\Core\View;
use App\Models\User;

$enrollments = $enrollments ?? [];
$pendingEnrollments = $pendingEnrollments ?? [];
$attempts = $attempts ?? [];
$link = static fn(string $path): string => App::url($path);

$userName = (string) (Session::get('user_name') ?? '');
$userRole = (string) (Session::get('user_role') ?? 'student');
$user = User::find((int) Session::get('user_id')) ?: [];
$avatarUrl = User::avatarUrl($user['avatar'] ?? null);

$initials = '?';
$parts = preg_split('/\s+/', trim($userName)) ?: [];
$first = mb_substr($parts[0] ?? '', 0, 1);
$last = count($parts) > 1 ? mb_substr((string) end($parts), 0, 1) : '';
$initials = mb_strtoupper($first . $last) ?: '?';

$totalCourses = count($enrollments);
$totalAttempts = count($attempts);
$averageScore = 0;
if ($totalAttempts > 0) {
    $sum = 0;
    foreach ($attempts as $a) {
        $sum += (int) ($a['score'] ?? 0);
    }
    $averageScore = (int) round(($sum / $totalAttempts) * 10) / 10;
}

$db = \App\Core\Database::connection();
$progressByCourse = [];

foreach ($enrollments as $course) {
    $cid = (int) ($course['id'] ?? 0);

    $stmt = $db->prepare('SELECT COUNT(*) FROM lessons WHERE course_id = :id');
    $stmt->execute(['id' => $cid]);
    $lessonCount = (int) $stmt->fetchColumn();

    $stmt = $db->prepare(
        'SELECT COUNT(DISTINCT a.quiz_id) FROM quiz_attempts a
         JOIN quizzes q ON q.id = a.quiz_id
         WHERE a.user_id = :user_id AND q.course_id = :course_id'
    );
    $stmt->execute(['user_id' => (int) Session::get('user_id'), 'course_id' => $cid]);
    $quizzesTaken = (int) $stmt->fetchColumn();

    $stmt = $db->prepare('SELECT COUNT(*) FROM quizzes WHERE course_id = :id');
    $stmt->execute(['id' => $cid]);
    $quizCount = (int) $stmt->fetchColumn();

    $progressByCourse[$cid] = [
        'lessons' => $lessonCount,
        'quizzes_taken' => $quizzesTaken,
        'quizzes_total' => $quizCount,
        'pct' => $quizCount > 0 ? (int) round(($quizzesTaken / $quizCount) * 100) : 0,
    ];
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
            <p class="lms-dash-eyebrow">Welcome back</p>
            <h1 class="lms-dash-title"><?= View::escape($userName ?: 'Learner') ?></h1>
        </div>
    </div>
    <div class="lms-dash-actions">
        <a class="btn btn-outline-secondary btn-sm" href="<?= View::escape($link('/profile')) ?>">
            <i class="bi bi-pencil-square me-1"></i>Edit profile
        </a>
        <a class="btn btn-primary btn-sm" href="<?= View::escape($link('/courses')) ?>">
            <i class="bi bi-search me-1"></i>Browse catalog
        </a>
    </div>
</header>

<section class="lms-stats" aria-label="Your statistics">
    <div class="lms-stat">
        <div class="lms-stat-icon lms-stat-icon-indigo"><i class="bi bi-journal-bookmark"></i></div>
        <div>
            <p class="lms-stat-label">Enrolled courses</p>
            <p class="lms-stat-value stat-value"><?= $totalCourses ?></p>
        </div>
    </div>
    <div class="lms-stat">
        <div class="lms-stat-icon lms-stat-icon-amber"><i class="bi bi-hourglass-split"></i></div>
        <div>
            <p class="lms-stat-label">Pending requests</p>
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
    <div class="lms-stat">
        <div class="lms-stat-icon lms-stat-icon-emerald"><i class="bi bi-graph-up-arrow"></i></div>
        <div>
            <p class="lms-stat-label">Average score</p>
            <p class="lms-stat-value stat-value"><?= View::escape((string) $averageScore) ?></p>
        </div>
    </div>
</section>

<?php if (!empty($pendingEnrollments)): ?>
    <div class="lms-panel mb-4">
        <div class="lms-panel-header">
            <h2 class="lms-panel-title mb-0">Pending enrollment requests</h2>
        </div>
        <ul class="lms-attempt-list">
            <?php foreach ($pendingEnrollments as $e): ?>
                <li class="lms-attempt-item">
                    <div>
                        <div class="lms-attempt-title"><?= View::escape($e['course_title'] ?? '') ?></div>
                        <div class="lms-attempt-meta"><?= View::escape($e['instructor'] ?? '') ?> · <?= View::escape($e['created_at'] ?? '') ?></div>
                    </div>
                    <span class="lms-chip">
                        <i class="bi bi-hourglass-split"></i>Awaiting approval
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="lms-panel h-100">
            <div class="lms-panel-header">
                <h2 class="lms-panel-title mb-0">My courses</h2>
                <a class="lms-panel-link" href="<?= View::escape($link('/courses')) ?>">
                    Browse catalog<i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            <?php if (empty($enrollments)): ?>
                <div class="lms-empty">
                    <i class="bi bi-journal-x" aria-hidden="true"></i>
                    <p>You have not enrolled in any courses yet.</p>
                    <a class="btn btn-primary btn-sm" href="<?= View::escape($link('/courses')) ?>">Find a course</a>
                </div>
            <?php else: ?>
                <ul class="lms-course-list">
                    <?php foreach ($enrollments as $course): ?>
                        <?php
                            $cid = (int) ($course['id'] ?? 0);
                            $prog = $progressByCourse[$cid] ?? ['lessons' => 0, 'quizzes_taken' => 0, 'quizzes_total' => 0, 'pct' => 0];
                        ?>
                        <li>
                            <a class="lms-course-item" href="<?= View::escape($link('/courses/' . $cid)) ?>">
                                <span class="lms-course-badge" aria-hidden="true">
                                    <i class="bi bi-book"></i>
                                </span>
                                <span class="lms-course-text">
                                    <span class="lms-course-title"><?= View::escape($course['title'] ?? '') ?></span>
                                    <span class="lms-course-meta">
                                        <?= View::escape($course['instructor'] ?? '') ?>
                                        · <?= $prog['lessons'] ?> lesson<?= $prog['lessons'] === 1 ? '' : 's' ?>
                                        · <?= $prog['quizzes_taken'] ?>/<?= $prog['quizzes_total'] ?> quizzes
                                    </span>
                                </span>
                                <span class="lms-progress-badge"><?= $prog['pct'] ?>%</span>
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
                <h2 class="lms-panel-title mb-0">Recent attempts</h2>
            </div>
            <?php if (empty($attempts)): ?>
                <div class="lms-empty">
                    <i class="bi bi-patch-question" aria-hidden="true"></i>
                    <p>No quiz attempts yet.</p>
                </div>
            <?php else: ?>
                <ul class="lms-attempt-list">
                    <?php foreach (array_slice($attempts, 0, 6) as $attempt): ?>
                        <?php
                            $score = (int) ($attempt['score'] ?? 0);
                            $total = (int) ($attempt['total'] ?? 0);
                            $pct = $total > 0 ? (int) round(($score / $total) * 100) : 0;
                            $tone = $pct >= 80 ? 'good' : ($pct >= 50 ? 'ok' : 'bad');
                        ?>
                        <li class="lms-attempt-item">
                            <div>
                                <div class="lms-attempt-title"><?= View::escape($attempt['quiz_title'] ?? '') ?></div>
                                <div class="lms-attempt-meta"><?= View::escape($attempt['created_at'] ?? '') ?></div>
                            </div>
                            <span class="lms-attempt-score lms-attempt-score-<?= $tone ?>">
                                <?= $score ?>/<?= $total ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>