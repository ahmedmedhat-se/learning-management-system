<?php
use App\Core\App;
use App\Core\View;

$appUrl = App::config('app.url', '');
$link = fn(string $path) => $appUrl . '/index.php?route=' . $path;
?>
<div class="text-center py-5">
    <div class="display-1 fw-bold text-body-tertiary">404</div>
    <h1 class="h3 fw-semibold mb-2">Page not found</h1>
    <p class="text-body-secondary">The page you requested does not exist.</p>
    <a class="btn btn-primary" href="<?= View::escape($link('/')) ?>">Back to home</a>
</div>