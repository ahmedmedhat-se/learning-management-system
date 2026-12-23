<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\CourseStatus;
use App\Core\View;
use App\Security\Csrf;

$courses = $courses ?? [];
$appUrl = rtrim((string) App::config('app.url', ''), '/');
$link = static fn(string $path): string => $appUrl . '/index.php?route=' . rawurlencode('/' . ltrim($path, '/'));
?>
<header class="lms-studio-header">
    <div>
        <p class="lms-studio-eyebrow">Instructor Studio</p>
        <h1 class="lms-studio-title">Course authoring</h1>
        <p class="lms-studio-copy">Submit courses for approval, then publish once approved.</p>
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
                               placeholder="e.g. Introduction to PHP 8">
                    </div>
                </div>
                <div class="lms-field">
                    <label for="course-description" class="lms-label">Description</label>
                    <textarea class="lms-input lms-textarea" id="course-description" name="description"
                              rows="4" required maxlength="5000"
                              placeholder="What will students learn?"></textarea>
                </div>
                <button class="btn btn-primary w-100" type="submit">
                    <i class="bi bi-send me-1" aria-hidden="true"></i>Submit for approval
                </button>
                <p class="lms-hint text-center mb-0">An administrator will review your submission.</p>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="lms-panel">
            <div class="lms-panel-header">
                <h2 class="lms-panel-title mb-0">Your courses</h2>
            </div>

            <?php if (empty($courses)): ?>
                <div class="lms-empty">
                    <i class="bi bi-journal-plus" aria-hidden="true"></i>
                    <p>No courses yet. Use the form to submit your first one.</p>
                </div>
            <?php else: ?>
                <ul class="lms-studio-list">
                    <?php foreach ($courses as $course): ?>
                        <?php
                            $cid = (int) ($course['id'] ?? 0);
                            $title = (string) ($course['title'] ?? 'Untitled');
                            $status = (string) ($course['status'] ?? CourseStatus::PENDING);
                            $published = (int) ($course['published'] ?? 0) === 1;
                            $description = (string) ($course['description'] ?? '');

                            $statusLabel = match ($status) {
                                CourseStatus::APPROVED => 'Approved',
                                CourseStatus::REJECTED => 'Rejected',
                                default => 'Pending review',
                            };
                            $statusClass = match ($status) {
                                CourseStatus::APPROVED => 'live',
                                CourseStatus::REJECTED => 'suspended',
                                default => 'draft',
                            };
                        ?>
                        <li class="lms-studio-item">
                            <div class="lms-studio-item-main">
                                <div class="lms-studio-item-title">
                                    <?= View::escape($title) ?>
                                    <span class="lms-status lms-status-<?= $statusClass ?>">
                                        <span class="lms-status-dot" aria-hidden="true"></span>
                                        <?= View::escape($statusLabel) ?>
                                    </span>
                                    <?php if ($published): ?>
                                        <span class="lms-status lms-status-live">
                                            <span class="lms-status-dot" aria-hidden="true"></span>Published
                                        </span>
                                    <?php endif; ?>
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
                                   title="Preview">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </a>

                                <?php if ($status === CourseStatus::APPROVED): ?>
                                    <?php if ($published): ?>
                                        <form method="post"
                                              action="<?= View::escape($link('/teach/courses/' . $cid . '/unpublish')) ?>"
                                              class="m-0">
                                            <?= Csrf::field() ?>
                                            <button class="btn btn-sm btn-outline-warning" type="submit">
                                                <i class="bi bi-eye-slash me-1" aria-hidden="true"></i>Unpublish
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post"
                                              action="<?= View::escape($link('/teach/courses/' . $cid . '/publish')) ?>"
                                              class="m-0">
                                            <?= Csrf::field() ?>
                                            <button class="btn btn-sm btn-primary" type="submit">
                                                <i class="bi bi-send-check me-1" aria-hidden="true"></i>Publish
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php elseif ($status === CourseStatus::PENDING): ?>
                                    <span class="lms-chip"><i class="bi bi-hourglass-split"></i>Awaiting admin review</span>
                                <?php else: ?>
                                    <span class="lms-chip"><i class="bi bi-x-circle"></i>Not approved</span>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>