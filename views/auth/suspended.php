<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\View;
use App\Security\Csrf;

$appUrl = rtrim((string) App::config('app.url', ''), '/');
$link = static fn(string $path): string => $appUrl . '/index.php?route=' . rawurlencode('/' . ltrim($path, '/'));
?>
<div class="lms-statuspage">
    <div class="lms-statuspage-icon lms-statuspage-icon-suspended" aria-hidden="true">
        <i class="bi bi-slash-circle"></i>
    </div>

    <p class="lms-statuspage-eyebrow">Account status</p>
    <h1 class="lms-statuspage-title">Account suspended</h1>
    <p class="lms-statuspage-copy">
        Your account has been suspended by an administrator. You cannot access the platform
        while this restriction is in place.
    </p>

    <div class="alert alert-danger lms-statuspage-alert" role="alert">
        <i class="bi bi-info-circle me-2" aria-hidden="true"></i>
        If you believe this is a mistake, please contact an administrator and provide your
        registered email address.
    </div>

    <div class="lms-statuspage-actions">
        <form method="post" action="<?= View::escape($link('/logout')) ?>" class="m-0">
            <?= Csrf::field() ?>
            <button class="btn btn-primary" type="submit">
                <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Sign out
            </button>
        </form>
    </div>
</div>