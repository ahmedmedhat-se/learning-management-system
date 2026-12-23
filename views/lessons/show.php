<?php
use App\Core\App;
use App\Core\View;

$lesson = $lesson ?? [];
$appUrl = App::config('app.url', '');
$link = fn(string $path) => $appUrl . '/index.php?route=' . $path;
?>
<div class="card border-0 shadow-sm">
    <div class="card-body p-4 p-lg-5">
        <a class="small text-decoration-none" href="<?= View::escape($link('/courses/' . (int) ($lesson['course_id'] ?? 0))) ?>">
            <i class="bi bi-arrow-left me-1"></i>Back to course
        </a>
        <h1 class="h3 fw-semibold mt-3 mb-4"><?= View::escape($lesson['title'] ?? 'Untitled lesson') ?></h1>
        <div class="lesson-content">
            <?= nl2br(View::escape($lesson['content'] ?? '')) ?>
        </div>
    </div>
</div>