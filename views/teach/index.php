<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\View;
use App\Security\Csrf;

$courses = $courses ?? [];
$appUrl = rtrim((string) App::config('app.url', ''), '/');
$link = static fn(string $path): string => $appUrl . '/index.php?route=' . rawurlencode('/' . ltrim($path, '/'));

$stats = [
    'total' => count($courses),
    'published' => 0,
    'draft' => 0,
];
foreach ($courses as $c) {
    if ((int) ($c['published'] ?? 0) === 1) {
        $stats['published']++;
    } else {
        $stats['draft']++;
    }
}
?>
<header class="lms-studio-header">
    <div>
        <p class="lms-studio-eyebrow">Instructor Studio</p>
        <h1 class="lms-studio-title">Course authoring</h1>
        <p class="lms-studio-copy">Create courses, add lessons and quizzes, then publish when ready.</p>
    </div>
    <div class="lms-studio-stats" aria-label="Course statistics">
        <div class="lms-studio-stat">
            <span class="lms-studio-stat-value stat-value"><?= (int) $stats['total'] ?></span>
            <span class="lms-studio-stat-label">Total</span>
        </div>
        <div class="lms-studio-stat">
            <span class="lms-studio-stat-value stat-value text-success"><?= (int) $stats['published'] ?></span>
            <span class="lms-studio-stat-label">Published</span>
        </div>
        <div class="lms-studio-stat">
            <span class="lms-studio-stat-value stat-value text-warning"><?= (int) $stats['draft'] ?></span>
            <span class="lms-studio-stat-label">Drafts</span>
        </div>
    </div>
</header>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="lms-panel">
            <h2 class="lms-panel-title">
                <i class="bi bi-plus-circle me-2" aria-hidden="true"></i>Create a course
            </h2>
            <form method="post" action="<?= View::escape($link('/teach/courses')) ?>" class="lms-form-stack" novalidate>
                <?= Csrf::field() ?>

                <div class="lms-field">
                    <label for="course-title" class="lms-label">Title</label>
                    <div class="lms-input-wrap">
                        <i class="bi bi-journal-bookmark lms-input-icon" aria-hidden="true"></i>
                        <input class="lms-input" id="course-title" name="title"
                               type="text" maxlength="180" required
                               placeholder="e.g. Introduction to PHP 8"
                               autocomplete="off">
                    </div>
                    <p class="lms-hint">Up to 180 characters.</p>
                </div>

                <div class="lms-field">
                    <label for="course-description" class="lms-label">Description</label>
                    <textarea class="lms-input lms-textarea" id="course-description" name="description"
                              rows="4" required maxlength="5000"
                              placeholder="What will students learn?"></textarea>
                    <p class="lms-hint">Visible on the course page.</p>
                </div>

                <button class="btn btn-primary w-100" type="submit">
                    <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Create course
                </button>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="lms-panel">
            <div class="lms-panel-header">
                <h2 class="lms-panel-title mb-0">Your courses</h2>
                <?php if (!empty($courses)): ?>
                    <span class="lms-panel-meta"><?= (int) $stats['total'] ?> course<?= $stats['total'] === 1 ? '' : 's' ?></span>
                <?php endif; ?>
            </div>

            <?php if (empty($courses)): ?>
                <div class="lms-empty">
                    <i class="bi bi-journal-plus" aria-hidden="true"></i>
                    <p>No courses yet. Use the form to create your first one.</p>
                </div>
            <?php else: ?>
                <ul class="lms-studio-list">
                    <?php foreach ($courses as $course): ?>
                        <?php
                            $cid = (int) ($course['id'] ?? 0);
                            $title = (string) ($course['title'] ?? 'Untitled');
                            $published = (int) ($course['published'] ?? 0) === 1;
                            $description = (string) ($course['description'] ?? '');
                        ?>
                        <li class="lms-studio-item">
                            <div class="lms-studio-item-main">
                                <div class="lms-studio-item-title">
                                    <?= View::escape($title) ?>
                                    <span class="lms-status lms-status-<?= $published ? 'live' : 'draft' ?>">
                                        <span class="lms-status-dot" aria-hidden="true"></span>
                                        <?= $published ? 'Published' : 'Draft' ?>
                                    </span>
                                </div>
                                <?php if ($description !== ''): ?>
                                    <p class="lms-studio-item-desc">
                                        <?= View::escape(mb_strimwidth($description, 0, 140, '…')) ?>
                                    </p>
                                <?php endif; ?>
                            </div>

                            <div class="lms-studio-item-actions">
                                <a class="btn btn-sm btn-outline-secondary"
                                   href="<?= View::escape($link('/courses/' . $cid)) ?>"
                                   title="Preview course">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </a>

                                <?php if (!$published): ?>
                                    <form method="post"
                                          action="<?= View::escape($link('/teach/courses/' . $cid . '/publish')) ?>"
                                          class="m-0">
                                        <?= Csrf::field() ?>
                                        <button class="btn btn-sm btn-primary" type="submit">
                                            <i class="bi bi-send-check me-1" aria-hidden="true"></i>Publish
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>