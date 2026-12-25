<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\View;
use App\Security\Csrf;

$course = $course ?? [];
$link = static fn(string $path): string => App::url($path);
$cid = (int) ($course['id'] ?? 0);
?>
<header class="lms-studio-header">
    <div>
        <p class="lms-studio-eyebrow">Instructor Studio</p>
        <h1 class="lms-studio-title">Edit course</h1>
    </div>
    <a class="btn btn-outline-secondary" href="<?= View::escape($link('/teach')) ?>">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</header>

<div class="lms-panel" style="max-width: 40rem;">
    <form method="post" action="<?= View::escape($link('/teach/courses/' . $cid)) ?>" class="lms-form-stack">
        <?= Csrf::field() ?>

        <div class="lms-field">
            <label for="course-title" class="lms-label">Title</label>
            <div class="lms-input-wrap">
                <i class="bi bi-journal-bookmark lms-input-icon" aria-hidden="true"></i>
                <input class="lms-input" id="course-title" name="title" type="text"
                       value="<?= View::escape($course['title'] ?? '') ?>" maxlength="180" required>
            </div>
        </div>

        <div class="lms-field">
            <label for="course-description" class="lms-label">Description</label>
            <textarea class="lms-input lms-textarea" id="course-description" name="description"
                      rows="5" required maxlength="5000"><?= View::escape($course['description'] ?? '') ?></textarea>
        </div>

        <div class="lms-form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check2 me-1"></i>Save changes
            </button>
        </div>
    </form>
</div>