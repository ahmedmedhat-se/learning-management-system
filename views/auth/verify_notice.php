<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\View;
use App\Security\Csrf;

$email = isset($email) && is_string($email) ? $email : '';
$link = static fn(string $path): string => App::url($path);
?>
<div class="lms-statuspage">
    <div class="lms-statuspage-icon lms-statuspage-icon-pending" aria-hidden="true">
        <i class="bi bi-envelope-paper"></i>
    </div>

    <p class="lms-statuspage-eyebrow">Email verification</p>
    <h1 class="lms-statuspage-title">Verify your email</h1>
    <p class="lms-statuspage-copy">
        We sent a verification link to
        <strong><?= View::escape($email) ?></strong>.
        Click the link in that email to continue.
    </p>

    <div class="alert alert-info lms-statuspage-alert" role="status">
        <i class="bi bi-info-circle me-2" aria-hidden="true"></i>
        The link expires in 24 hours. Check your spam folder if you don't see it.
        <br>
        For local development, the link is also written to <code>storage/logs/mail.log</code>.
    </div>

    <div class="lms-statuspage-actions">
        <form method="post" action="<?= View::escape($link('/verify-email/resend')) ?>" class="m-0">
            <?= Csrf::field() ?>
            <button class="btn btn-primary" type="submit">
                <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>Resend verification email
            </button>
        </form>
        <form method="post" action="<?= View::escape($link('/logout')) ?>" class="m-0">
            <?= Csrf::field() ?>
            <button class="btn btn-outline-secondary" type="submit">
                <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Sign out
            </button>
        </form>
    </div>
</div>