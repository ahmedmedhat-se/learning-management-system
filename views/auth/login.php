<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Session;
use App\Core\View;
use App\Security\Csrf;

$appUrl = rtrim((string) App::config('app.url', ''), '/');
$appName = (string) App::config('app.name', 'LMS');
$link = static fn(string $path): string => $appUrl . '/index.php?route=' . rawurlencode('/' . ltrim($path, '/'));
$oldEmail = Session::get('_old_email', '');
$oldEmail = is_string($oldEmail) ? $oldEmail : '';
?>
<div class="lms-auth-wrap">
    <div class="lms-auth-card">

        <aside class="lms-auth-aside" aria-hidden="true">
            <div class="lms-auth-aside-inner">
                <span class="lms-auth-mark">
                    <i class="bi bi-mortarboard-fill"></i>
                </span>
                <h2 class="lms-auth-aside-title"><?= View::escape($appName) ?></h2>
                <p class="lms-auth-aside-copy">
                    A secure platform for courses, lessons, and quizzes — built with PHP 8 and MySQL.
                </p>
                <ul class="lms-auth-features">
                    <li><i class="bi bi-shield-check"></i>CSRF-protected forms</li>
                    <li><i class="bi bi-lock"></i>Argon2id password hashing</li>
                    <li><i class="bi bi-person-badge"></i>Role-based access</li>
                </ul>
            </div>
        </aside>

        <section class="lms-auth-main" aria-labelledby="login-title">
            <div class="lms-auth-header">
                <h1 id="login-title" class="lms-auth-title">Welcome back</h1>
                <p class="lms-auth-subtitle">Sign in to continue learning.</p>
            </div>

            <form method="post" action="<?= View::escape($link('/login')) ?>" class="lms-auth-form" novalidate autocomplete="on">
                <?= Csrf::field() ?>

                <div class="lms-field">
                    <label for="login-email" class="lms-label">Email</label>
                    <div class="lms-input-wrap">
                        <i class="bi bi-envelope lms-input-icon" aria-hidden="true"></i>
                        <input
                            type="email"
                            class="lms-input"
                            id="login-email"
                            name="email"
                            value="<?= View::escape($oldEmail) ?>"
                            autocomplete="email"
                            inputmode="email"
                            spellcheck="false"
                            required
                            maxlength="190"
                            aria-required="true"
                            aria-describedby="login-email-error">
                    </div>
                    <p id="login-email-error" class="lms-error" role="alert" aria-live="polite"></p>
                </div>

                <div class="lms-field">
                    <div class="d-flex justify-content-between align-items-center">
                        <label for="login-password" class="lms-label mb-0">Password</label>
                    </div>
                    <div class="lms-input-wrap">
                        <i class="bi bi-key lms-input-icon" aria-hidden="true"></i>
                        <input
                            type="password"
                            class="lms-input lms-input-password"
                            id="login-password"
                            name="password"
                            autocomplete="current-password"
                            required
                            minlength="8"
                            aria-required="true"
                            aria-describedby="login-password-error">
                        <button
                            type="button"
                            class="lms-password-toggle"
                            data-password-toggle="login-password"
                            aria-label="Show password"
                            aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p id="login-password-error" class="lms-error" role="alert" aria-live="polite"></p>
                </div>

                <button type="submit" class="btn btn-primary w-100 lms-auth-submit">
                    <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Sign in
                </button>
            </form>

            <p class="lms-auth-switch">
                New here? <a href="<?= View::escape($link('/register')) ?>">Create an account</a>
            </p>
        </section>

    </div>
</div>