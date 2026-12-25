<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\View;
use App\Models\CourseMaterial;
use App\Security\Csrf;

$course = $course ?? [];
$lessons = $lessons ?? [];
$quizzes = $quizzes ?? [];
$materials = $materials ?? [];
$enrollment = $enrollment ?? null;
$canEnroll = $canEnroll ?? false;
$isEnrolled = $isEnrolled ?? false;
$isPending = $isPending ?? false;
$link = static fn(string $path): string => App::url($path);
$courseId = (int) ($course['id'] ?? 0);
?>
<div class="row g-4">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h1 class="h3 fw-semibold mb-2"><?= View::escape($course['title'] ?? 'Untitled course') ?></h1>
                <p class="text-body-secondary mb-3">
                    <i class="bi bi-person me-1"></i><?= View::escape($course['instructor'] ?? 'Unknown instructor') ?>
                </p>
                <p class="mb-0"><?= nl2br(View::escape($course['description'] ?? '')) ?></p>
            </div>
        </div>

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-body border-0 pt-4">
                <h2 class="h5 fw-semibold mb-0">Materials</h2>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($materials)): ?>
                    <div class="list-group-item text-body-secondary">No materials yet.</div>
                <?php else: ?>
                    <?php foreach ($materials as $m): ?>
                        <?php $mid = (int) ($m['id'] ?? 0); ?>
                        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                           href="<?= View::escape(CourseMaterial::downloadUrl($mid)) ?>">
                            <span>
                                <i class="bi bi-file-earmark me-2"></i><?= View::escape($m['title'] ?? '') ?>
                                <span class="small text-body-secondary">· <?= View::escape($m['uploader_name'] ?? '') ?></span>
                            </span>
                            <i class="bi bi-download text-body-secondary"></i>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-body border-0 pt-4">
                <h2 class="h5 fw-semibold mb-0">Lessons</h2>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($lessons)): ?>
                    <div class="list-group-item text-body-secondary">No lessons yet.</div>
                <?php else: ?>
                    <?php foreach ($lessons as $lesson): ?>
                        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                           href="<?= View::escape($link('/lessons/' . (int) ($lesson['id'] ?? 0))) ?>">
                            <span><?= View::escape($lesson['title'] ?? '') ?></span>
                            <i class="bi bi-chevron-right text-body-secondary"></i>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-body border-0 pt-4">
                <h2 class="h5 fw-semibold mb-0">Quizzes</h2>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($quizzes)): ?>
                    <div class="list-group-item text-body-secondary">No quizzes yet.</div>
                <?php else: ?>
                    <?php foreach ($quizzes as $quiz): ?>
                        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                           href="<?= View::escape($link('/quizzes/' . (int) ($quiz['id'] ?? 0))) ?>">
                            <span><?= View::escape($quiz['title'] ?? '') ?></span>
                            <i class="bi bi-chevron-right text-body-secondary"></i>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="h6 fw-semibold text-uppercase text-body-secondary mb-3">Enrollment</h2>
                <?php if ($isEnrolled): ?>
                    <div class="alert alert-success mb-0">
                        <i class="bi bi-check-circle-fill me-2"></i>You are enrolled.
                    </div>
                <?php elseif ($isPending): ?>
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-hourglass-split me-2"></i>Enrollment pending approval.
                    </div>
                <?php elseif ($canEnroll): ?>
                    <form method="post" action="<?= View::escape($link('/courses/' . $courseId . '/enroll')) ?>">
                        <?= Csrf::field() ?>
                        <button class="btn btn-primary w-100" type="submit">
                            <i class="bi bi-plus-circle me-1"></i>Request enrollment
                        </button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-light border text-body-secondary mb-0">
                        Enrollment is only available for students.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>