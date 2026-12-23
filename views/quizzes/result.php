<?php
use App\Core\App;
use App\Core\View;

$attempt = $attempt ?? [];
$appUrl = App::config('app.url', '');
$link = fn(string $path) => $appUrl . '/index.php?route=' . $path;
$score = (int) ($attempt['score'] ?? 0);
$total = (int) ($attempt['total'] ?? 0);
?>
<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card border-0 shadow-sm text-center">
            <div class="card-body p-4 p-lg-5">
                <i class="bi bi-award display-1 text-primary"></i>
                <h1 class="h3 fw-semibold mt-3">Quiz completed</h1>
                <p class="text-body-secondary">Your result is ready.</p>
                <div class="display-5 fw-bold mb-3">
                    <?= $score ?>/<?= $total ?>
                </div>
                <a class="btn btn-outline-primary" href="<?= View::escape($link('/dashboard')) ?>">
                    Back to dashboard
                </a>
            </div>
        </div>
    </div>
</div>