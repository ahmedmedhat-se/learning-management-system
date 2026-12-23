<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\View;
use App\Security\Csrf;

$user = $user ?? [];
$avatarUrl = $avatarUrl ?? null;
$pendingName = isset($pendingName) && is_string($pendingName) ? $pendingName : '';
$appUrl = rtrim((string) App::config('app.url', ''), '/');
$link = static fn(string $path): string => $appUrl . '/index.php?route=' . rawurlencode('/' . ltrim($path, '/'));
$name = (string) ($user['name'] ?? '');
$email = (string) ($user['email'] ?? '');
$role = (string) ($user['role'] ?? 'student');
$roleLabel = ucfirst($role);

$initials = '?';
$parts = preg_split('/\s+/', trim($name)) ?: [];
$first = mb_substr($parts[0] ?? '', 0, 1);
$last = count($parts) > 1 ? mb_substr((string) end($parts), 0, 1) : '';
$initials = mb_strtoupper($first . $last) ?: '?';
?>
<div class="lms-profile-grid">
    <section class="lms-profile-card" aria-labelledby="profile-identity">
        <div class="lms-profile-banner" aria-hidden="true"></div>
        <div class="lms-profile-body">
            <div class="lms-profile-avatar">
                <?php if ($avatarUrl): ?>
                    <img src="<?= View::escape($avatarUrl) ?>" alt="Profile picture of <?= View::escape($name) ?>">
                <?php else: ?>
                    <span><?= View::escape($initials) ?></span>
                <?php endif; ?>
            </div>
            <h1 id="profile-identity" class="lms-profile-name"><?= View::escape($name) ?></h1>
            <p class="lms-profile-meta">
                <span class="lms-chip"><i class="bi bi-person-badge"></i><?= View::escape($roleLabel) ?></span>
                <span class="lms-chip"><i class="bi bi-envelope"></i><?= View::escape($email) ?></span>
            </p>
        </div>
    </section>

    <section class="lms-profile-forms">

        <?php if ($pendingName !== ''): ?>
            <div class="alert alert-warning d-flex align-items-start gap-2" role="status">
                <i class="bi bi-hourglass-split mt-1" aria-hidden="true"></i>
                <div>
                    <strong>Name change pending approval.</strong><br>
                    You requested to change your name to <strong><?= View::escape($pendingName) ?></strong>.
                    An administrator will review it shortly.
                </div>
            </div>
        <?php endif; ?>

        <div class="lms-panel">
            <h2 class="lms-panel-title">Edit profile</h2>
            <form method="post" action="<?= View::escape($link('/profile')) ?>" enctype="multipart/form-data" class="lms-form-stack">
                <?= Csrf::field() ?>

                <div class="lms-field">
                    <label for="profile-name" class="lms-label">Full name</label>
                    <div class="lms-input-wrap">
                        <i class="bi bi-person lms-input-icon" aria-hidden="true"></i>
                        <input class="lms-input" type="text" id="profile-name" name="name"
                               value="<?= View::escape($name) ?>" required maxlength="120"
                               autocomplete="name">
                    </div>
                    <p class="lms-hint">
                        <?php if ($role === 'admin'): ?>
                            Displayed across the app. Changes take effect immediately.
                        <?php else: ?>
                            Name changes require admin approval. Your current name stays visible until approved.
                        <?php endif; ?>
                    </p>
                </div>

                <div class="lms-field">
                    <label for="profile-avatar" class="lms-label">Profile picture</label>
                    <input class="lms-file" type="file" id="profile-avatar" name="avatar"
                           accept="image/jpeg,image/png,image/webp,image/gif">
                    <p class="lms-hint">JPG, PNG, WEBP, or GIF · up to 2 MB.</p>
                </div>

                <div class="lms-form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2 me-1"></i>Save changes
                    </button>
                    <a class="btn btn-outline-secondary" href="<?= View::escape($link('/dashboard')) ?>">
                        Back to dashboard
                    </a>
                </div>
            </form>
        </div>

        <?php if ($avatarUrl): ?>
            <div class="lms-panel lms-panel-danger">
                <h2 class="lms-panel-title">Remove avatar</h2>
                <p class="lms-panel-copy">You will revert to initials in the navbar and dashboard.</p>
                <form method="post" action="<?= View::escape($link('/profile/avatar/remove')) ?>">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-outline-danger">
                        <i class="bi bi-trash3 me-1"></i>Remove picture
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </section>
</div>