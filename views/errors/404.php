<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\View;

$appUrl = rtrim((string) App::config('app.url', ''), '/');
$link = static fn(string $path): string => $appUrl . '/index.php?route=' . rawurlencode('/' . ltrim($path, '/'));
$message = isset($message) && is_string($message) && $message !== ''
    ? $message
    : 'The page you requested does not exist.';
?>
<section class="lms-error-page" aria-labelledby="error-title">
    <p class="lms-error-code" aria-hidden="true">404</p>
    <h1 id="error-title" class="lms-error-title">Page not found</h1>
    <p class="lms-error-message"><?= View::escape($message) ?></p>
    <div class="lms-error-actions">
        <a class="btn btn-primary" href="<?= View::escape($link('/')) ?>">
            <i class="bi bi-house-door me-1"></i>Go to catalog
        </a>
        <a class="btn btn-outline-secondary" href="<?= View::escape($link('/dashboard')) ?>">
            <i class="bi bi-speedometer2 me-1"></i>Dashboard
        </a>
    </div>
</section>