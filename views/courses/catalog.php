<?php
use App\Core\App;
use App\Core\View;

$courses = $courses ?? [];
$appUrl = App::config('app.url', '');
$link = fn(string $path) => $appUrl . '/index.php?route=' . $path;
?>
<div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
    <div>
        <h1 class="h2 fw-semibold mb-1">Course catalog</h1>
        <p class="text-body-secondary mb-0">Explore published courses and start learning.</p>
    </div>
    <a class="btn btn-primary" href="<?= View::escape($link('/teach')) ?>">
        <i class="bi bi-plus-circle me-1"></i>New course
    </a>
</div>

<div class="row g-4">
    <?php if (empty($courses)): ?>
        <div class="col-12">
            <div class="alert alert-light border text-center py-5">
                <i class="bi bi-journal-x fs-1 text-body-secondary d-block mb-2"></i>
                <p class="mb-0 text-body-secondary">No published courses yet.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($courses as $course): ?>
            <div class="col-12 col-md-6 col-xl-4">
                <article class="card h-100 border-0 shadow-sm course-card">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge text-bg-primary-subtle text-primary-emphasis">Published</span>
                        </div>
                        <h2 class="h5 fw-semibold"><?= View::escape($course['title'] ?? '') ?></h2>
                        <p class="text-body-secondary small flex-grow-1">
                            <?= View::escape(mb_strimwidth((string) ($course['description'] ?? ''), 0, 140, '…')) ?>
                        </p>
                        <div class="small text-body-secondary mb-3">
                            <i class="bi bi-person me-1"></i><?= View::escape($course['instructor'] ?? '') ?>
                        </div>
                        <a class="btn btn-outline-primary stretched-link" href="<?= View::escape($link('/courses/' . (int) ($course['id'] ?? 0))) ?>">
                            View course
                        </a>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>