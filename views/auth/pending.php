<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\View;
use App\Security\Csrf;

$status = isset($status) && is_string($status) ? $status : 'pending';
$appUrl = rtrim((string) App::config('app.url', ''), '/');
$link = static fn(string $path): string => $appUrl . '/index.php?route=' . rawurlencode('/' . ltrim($path, '/'));
?>
<div class="lms-statuspage">
    <div class="lms-statuspage-icon lms-statuspage-icon-pending" aria-hidden="true">
        <i class="bi bi-hourglass-split"></i>
    </div>

    <p class="lms-statuspage-eyebrow">Account status</p>
    <h1 class="lms-statuspage-title">Awaiting approval</h1>
    <p class="lms-statuspage-copy">
        Your account has been created and is currently under review. An administrator will
        assign your role and activate your access shortly.
    </p>

    <ol class="lms-statuspage-steps" aria-label="Approval steps">
        <li class="lms-statuspage-step lms-statuspage-step-done">
            <span class="lms-statuspage-step-dot" aria-hidden="true"><i class="bi bi-check"></i></span>
            <div>
                <div class="lms-statuspage-step-title">Registration complete</div>
                <div class="lms-statuspage-step-copy">Your account was created successfully.</div>
            </div>
        </li>
        <li class="lms-statuspage-step lms-statuspage-step-current">
            <span class="lms-statuspage-step-dot" aria-hidden="true"><i class="bi bi-hourglass"></i></span>
            <div>
                <div class="lms-statuspage-step-title">Admin review</div>
                <div class="lms-statuspage-step-copy">An administrator is reviewing your account.</div>
            </div>
        </li>
        <li class="lms-statuspage-step">
            <span class="lms-statuspage-step-dot" aria-hidden="true"><i class="bi bi-unlock"></i></span>
            <div>
                <div class="lms-statuspage-step-title">Account activated</div>
                <div class="lms-statuspage-step-copy">You will gain access once approved.</div>
            </div>
        </li>
    </ol>

    <div class="lms-statuspage-actions">
        <a class="btn btn-outline-secondary" href="<?= View::escape($link('/courses')) ?>">
            <i class="bi bi-collection me-1" aria-hidden="true"></i>Browse catalog
        </a>
        <form method="post" action="<?= View::escape($link('/logout')) ?>" class="m-0">
            <?= Csrf::field() ?>
            <button class="btn btn-outline-danger" type="submit">
                <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Sign out
            </button>
        </form>
    </div>
</div>