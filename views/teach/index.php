<?php
use App\Core\App;
use App\Core\View;
use App\Security\Csrf;

$courses = $courses ?? [];
$appUrl = App::config('app.url', '');
$link = fn(string $path) => $appUrl . '/index.php?route=' . $path;
?>
<div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
    <div>
        <h1 class="h2 fw-semibold mb-1">Instructor Studio</h1>
        <p class="text-body-secondary mb-0">Create courses, add lessons, and publish.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="h5 fw-semibold mb-3">Create a course</h2>
                <form method="post" action="<?= View::escape($link('/teach/courses')) ?>">
                    <?= Csrf::field() ?>
                    <div class="mb-3">
                        <label for="title" class="form-label">Title</label>
                        <input class="form-control" id="title" name="title" maxlength="180" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                    </div>
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-plus-circle me-1"></i>Create course
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-body border-0 pt-4">
                <h2 class="h5 fw-semibold mb-0">Your courses</h2>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($courses)): ?>
                    <div class="list-group-item text-body-secondary py-4">No courses created yet.</div>
                <?php else: ?>
                    <?php foreach ($courses as $course): ?>
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-semibold"><?= View::escape($course['title'] ?? '') ?></div>
                                    <div class="small text-body-secondary">
                                        <?= (int) ($course['published'] ?? 0) === 1 ? 'Published' : 'Draft' ?>
                                    </div>
                                </div>
                                <?php if ((int) ($course['published'] ?? 0) !== 1): ?>
                                    <form method="post" action="<?= View::escape($link('/teach/courses/' . (int) ($course['id'] ?? 0) . '/publish')) ?>">
                                        <?= Csrf::field() ?>
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Publish</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>