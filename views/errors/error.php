<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\View;

$code = (int) ($code ?? 404);
$heading = (string) ($heading ?? '');
$message = (string) ($message ?? '');
$link = static fn(string $path): string => App::url($path);

$titles = [
    400 => 'Bad request',
    401 => 'Authentication required',
    403 => 'Access denied',
    404 => 'Page not found',
    405 => 'Method not allowed',
    419 => 'Session expired',
    429 => 'Too many requests',
    500 => 'Something went wrong',
    502 => 'Bad gateway',
    503 => 'Service unavailable',
];

$heading = $heading !== '' ? $heading : ($titles[$code] ?? 'Error');
$message = $message !== '' ? $message : 'An error occurred while processing your request.';
?>
<section class="lms-error-page" aria-labelledby="error-title">
    <p class="lms-error-code" aria-hidden="true"><?= $code ?></p>
    <h1 id="error-title" class="lms-error-title"><?= View::escape($heading) ?></h1>
    <p class="lms-error-message"><?= View::escape($message) ?></p>
    <div class="lms-error-actions">
        <a class="btn btn-primary" href="<?= View::escape($link('/')) ?>">
            <i class="bi bi-house-door me-1" aria-hidden="true"></i>Go to catalog
        </a>
        <a class="btn btn-outline-secondary" href="<?= View::escape($link('/dashboard')) ?>">
            <i class="bi bi-speedometer2 me-1" aria-hidden="true"></i>Dashboard
        </a>
    </div>
</section>