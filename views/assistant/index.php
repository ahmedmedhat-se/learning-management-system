<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\View;
use App\Models\CourseMaterial;
use App\Security\Csrf;

$courses = $courses ?? [];
$materialsByCourse = $materialsByCourse ?? [];
$link = static fn(string $path): string => App::url($path);
?>
<header class="lms-studio-header">
    <div>
        <p class="lms-studio-eyebrow">Assistant Studio</p>
        <h1 class="lms-studio-title">Course materials</h1>
        <p class="lms-studio-copy">Upload, edit, and manage materials for your assigned courses.</p>
    </div>
</header>

<?php if (empty($courses)): ?>
    <div class="lms-empty lms-empty-lg">
        <i class="bi bi-journal-x" aria-hidden="true"></i>
        <h2 class="h5 fw-semibold mb-1">No courses assigned</h2>
        <p>An administrator must assign you to a course before you can upload materials.</p>
    </div>
<?php else: ?>

    <div class="row g-4">
        <div class="col-12 col-lg-5">
            <div class="lms-panel">
                <h2 class="lms-panel-title">
                    <i class="bi bi-cloud-upload me-2" aria-hidden="true"></i>Upload material
                </h2>
                <form method="post" action="<?= View::escape($link('/assistant/upload')) ?>" enctype="multipart/form-data" class="lms-form-stack">
                    <?= Csrf::field() ?>

                    <div class="lms-field">
                        <label for="material-course" class="lms-label">Course</label>
                        <select class="lms-select" id="material-course" name="course_id" required>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?= (int) ($c['id'] ?? 0) ?>">
                                    <?= View::escape($c['title'] ?? 'Untitled') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="lms-field">
                        <label for="material-title" class="lms-label">Title</label>
                        <div class="lms-input-wrap">
                            <i class="bi bi-type lms-input-icon" aria-hidden="true"></i>
                            <input class="lms-input" id="material-title" name="title" type="text" maxlength="180" required>
                        </div>
                    </div>

                    <div class="lms-field">
                        <label for="material-description" class="lms-label">Description (optional)</label>
                        <textarea class="lms-input lms-textarea" id="material-description" name="description" rows="3" maxlength="1000"></textarea>
                    </div>

                    <div class="lms-field">
                        <label for="material-file" class="lms-label">File</label>
                        <input class="lms-file" type="file" id="material-file" name="material" required
                               accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.jpg,.jpeg,.png,.webp,.mp4,.mp3">
                        <p class="lms-hint">Max 10 MB. PDF, Word, PowerPoint, Excel, images, video, audio.</p>
                    </div>

                    <button class="btn btn-primary w-100" type="submit">
                        <i class="bi bi-cloud-upload me-1" aria-hidden="true"></i>Upload
                    </button>
                </form>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <?php foreach ($courses as $course): ?>
                <?php
                    $cid = (int) ($course['id'] ?? 0);
                    $materials = $materialsByCourse[$cid] ?? [];
                ?>
                <div class="lms-panel mb-4">
                    <div class="lms-panel-header">
                        <h2 class="lms-panel-title mb-0"><?= View::escape($course['title'] ?? '') ?></h2>
                        <a class="lms-panel-link" href="<?= View::escape($link('/courses/' . $cid)) ?>">
                            View course<i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>

                    <?php if (empty($materials)): ?>
                        <div class="lms-empty">
                            <i class="bi bi-folder2-open" aria-hidden="true"></i>
                            <p>No materials uploaded yet.</p>
                        </div>
                    <?php else: ?>
                        <ul class="lms-studio-list">
                            <?php foreach ($materials as $m): ?>
                                <?php $mid = (int) ($m['id'] ?? 0); ?>
                                <li class="lms-studio-item">
                                    <div class="lms-studio-item-main">
                                        <div class="lms-studio-item-title">
                                            <?= View::escape($m['title'] ?? '') ?>
                                        </div>
                                        <div class="small text-body-secondary">
                                            <?= View::escape($m['file_name'] ?? '') ?>
                                            · <?= number_format(((int) ($m['file_size'] ?? 0)) / 1024, 1) ?> KB
                                            · <?= View::escape($m['created_at'] ?? '') ?>
                                        </div>
                                    </div>
                                    <div class="lms-studio-item-actions">
                                        <a class="btn btn-sm btn-outline-secondary"
                                           href="<?= View::escape(CourseMaterial::downloadUrl((string) ($m['file_path'] ?? ''))) ?>"
                                           target="_blank" rel="noopener" title="Download">
                                            <i class="bi bi-download"></i>
                                        </a>
                                        <a class="btn btn-sm btn-outline-primary"
                                           href="<?= View::escape($link('/assistant/materials/' . $mid . '/edit')) ?>"
                                           title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="post"
                                              action="<?= View::escape($link('/assistant/materials/' . $mid . '/delete')) ?>"
                                              class="d-inline">
                                            <?= Csrf::field() ?>
                                            <button class="btn btn-sm btn-outline-danger" type="submit" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

<?php endif; ?>