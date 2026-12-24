<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\View;
use App\Security\Csrf;

$material = $material ?? [];
$link = static fn(string $path): string => App::url($path);
?>
<header class="lms-studio-header">
    <div>
        <p class="lms-studio-eyebrow">Assistant Studio</p>
        <h1 class="lms-studio-title">Edit material</h1>
    </div>
    <a class="btn btn-outline-secondary" href="<?= View::escape($link('/assistant')) ?>">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</header>

<div class="lms-panel" style="max-width: 40rem;">
    <form method="post" action="<?= View::escape($link('/assistant/materials/' . (int) ($material['id'] ?? 0))) ?>" class="lms-form-stack">
        <?= Csrf::field() ?>

        <div class="lms-field">
            <label for="edit-title" class="lms-label">Title</label>
            <div class="lms-input-wrap">
                <i class="bi bi-type lms-input-icon" aria-hidden="true"></i>
                <input class="lms-input" id="edit-title" name="title" type="text"
                       value="<?= View::escape($material['title'] ?? '') ?>" maxlength="180" required>
            </div>
        </div>

        <div class="lms-field">
            <label for="edit-description" class="lms-label">Description</label>
            <textarea class="lms-input lms-textarea" id="edit-description" name="description" rows="4" maxlength="1000"><?= View::escape($material['description'] ?? '') ?></textarea>
        </div>

        <div class="lms-field">
            <label class="lms-label">File</label>
            <p class="small text-body-secondary">
                <i class="bi bi-file-earmark me-1"></i>
                <?= View::escape($material['file_name'] ?? '') ?>
                · <?= number_format(((int) ($material['file_size'] ?? 0)) / 1024, 1) ?> KB
            </p>
            <p class="lms-hint">File content cannot be changed. Delete and re-upload to replace it.</p>
        </div>

        <div class="lms-form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check2 me-1"></i>Save changes
            </button>
        </div>
    </form>
</div>