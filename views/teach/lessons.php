<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\View;
use App\Security\Csrf;

$course = $course ?? [];
$lessons = $lessons ?? [];
$link = static fn(string $path): string => App::url($path);
$cid = (int) ($course['id'] ?? 0);
?>
<header class="lms-studio-header">
    <div>
        <p class="lms-studio-eyebrow">Instructor Studio</p>
        <h1 class="lms-studio-title"><?= View::escape($course['title'] ?? '') ?></h1>
        <p class="lms-studio-copy">Manage lessons for this course.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= View::escape($link('/teach')) ?>">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</header>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="lms-panel">
            <h2 class="lms-panel-title"><i class="bi bi-plus-circle me-2" aria-hidden="true"></i>Add lesson</h2>
            <form method="post" action="<?= View::escape($link('/teach/lessons')) ?>" class="lms-form-stack" novalidate>
                <?= Csrf::field() ?>
                <input type="hidden" name="course_id" value="<?= $cid ?>">

                <div class="lms-field">
                    <label for="lesson-title" class="lms-label">Title</label>
                    <div class="lms-input-wrap">
                        <i class="bi bi-type lms-input-icon" aria-hidden="true"></i>
                        <input class="lms-input" id="lesson-title" name="title" type="text" maxlength="180" required>
                    </div>
                </div>

                <div class="lms-field">
                    <label for="lesson-content" class="lms-label">Content</label>
                    <textarea class="lms-input lms-textarea" id="lesson-content" name="content" rows="6" required></textarea>
                </div>

                <div class="lms-field">
                    <label for="lesson-position" class="lms-label">Order</label>
                    <input class="lms-input" id="lesson-position" name="position" type="number" min="0" value="<?= count($lessons) ?>">
                    <p class="lms-hint">Lower numbers appear first.</p>
                </div>

                <button class="btn btn-primary w-100" type="submit">
                    <i class="bi bi-plus-circle me-1"></i>Add lesson
                </button>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="lms-panel">
            <div class="lms-panel-header">
                <h2 class="lms-panel-title mb-0">Lessons</h2>
                <span class="lms-panel-meta"><?= count($lessons) ?> lesson<?= count($lessons) === 1 ? '' : 's' ?></span>
            </div>

            <?php if (empty($lessons)): ?>
                <div class="lms-empty">
                    <i class="bi bi-journal-plus" aria-hidden="true"></i>
                    <p>No lessons yet. Use the form to add one.</p>
                </div>
            <?php else: ?>
                <ul class="lms-studio-list">
                    <?php foreach ($lessons as $lesson): ?>
                        <?php $lid = (int) ($lesson['id'] ?? 0); ?>
                        <li class="lms-studio-item">
                            <div class="lms-studio-item-main">
                                <div class="lms-studio-item-title">
                                    #<?= (int) ($lesson['position'] ?? 0) ?> · <?= View::escape($lesson['title'] ?? '') ?>
                                </div>
                                <div class="small text-body-secondary">
                                    <?= View::escape(mb_strimwidth((string) ($lesson['content'] ?? ''), 0, 120, '…')) ?>
                                </div>
                            </div>
                            <div class="lms-studio-item-actions">
                                <a class="btn btn-sm btn-outline-secondary"
                                   href="<?= View::escape($link('/lessons/' . $lid)) ?>"
                                   title="Preview">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>