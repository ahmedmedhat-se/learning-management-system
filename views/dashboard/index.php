<?php
use App\Core\App;
use App\Core\View;

$enrollments = $enrollments ?? [];
$attempts = $attempts ?? [];
$appUrl = App::config('app.url', '');
$link = fn(string $path) => $appUrl . '/index.php?route=' . $path;
?>
<h1 class="h2 fw-semibold mb-4">Dashboard</h1>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-body border-0 pt-4">
                <h2 class="h5 fw-semibold mb-0">My courses</h2>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($enrollments)): ?>
                    <div class="list-group-item text-body-secondary py-4">
                        You have not enrolled in any courses. <a href="<?= View::escape($link('/courses')) ?>">Browse catalog</a>.
                    </div>
                <?php else: ?>
                    <?php foreach ($enrollments as $course): ?>
                        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                           href="<?= View::escape($link('/courses/' . (int) ($course['id'] ?? 0))) ?>">
                            <div>
                                <div class="fw-semibold"><?= View::escape($course['title'] ?? '') ?></div>
                                <div class="small text-body-secondary"><?= View::escape($course['instructor'] ?? '') ?></div>
                            </div>
                            <i class="bi bi-chevron-right text-body-secondary"></i>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-body border-0 pt-4">
                <h2 class="h5 fw-semibold mb-0">Recent attempts</h2>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($attempts)): ?>
                    <div class="list-group-item text-body-secondary py-4">No quiz attempts yet.</div>
                <?php else: ?>
                    <?php foreach ($attempts as $attempt): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold"><?= View::escape($attempt['quiz_title'] ?? '') ?></div>
                                <div class="small text-body-secondary"><?= View::escape($attempt['created_at'] ?? '') ?></div>
                            </div>
                            <span class="badge text-bg-primary fs-6">
                                <?= (int) ($attempt['score'] ?? 0) ?>/<?= (int) ($attempt['total'] ?? 0) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>