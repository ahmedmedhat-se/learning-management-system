<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Session;
use App\Core\View;
use App\Security\Csrf;

$appUrl = rtrim((string) App::config('app.url', ''), '/');
$appName = (string) App::config('app.name', 'LMS');
$link = static fn(string $path): string => $appUrl . '/index.php?route=' . rawurlencode('/' . ltrim($path, '/'));
$oldName = Session::get('_old_name', '');
$oldEmail = Session::get('_old_email', '');
$oldName = is_string($oldName) ? $oldName : '';
$oldEmail = is_string($oldEmail) ? $oldEmail : '';
?>
<div class="lms-auth-wrap">
    <div class="lms-auth-card">

        <aside class="lms-auth-aside" aria-hidden="true">
            <div class="lms-auth-aside-inner">
                <span class="lms-auth-mark">
                    <i class="bi bi-mortarboard-fill"></i>
                </span>
                <h2 class="lms-auth-aside-title">Start learning today</h2>
                <p class="lms-auth-aside-copy">
                    Join as a student, enroll in courses, take quizzes, and track your progress.
                </p>
                <ul class="lms-auth-features">
                    <li><i class="bi bi-journal-check"></i>Structured lessons</li>
                    <li><i class="bi bi-patch-question"></i>Interactive quizzes</li>
                    <li><i class="bi bi-graph-up"></i>Progress dashboard</li>
                </ul>
            </div>
        </aside>

        <section class="lms-auth-main" aria-labelledby="register-title">
            <div class="lms-auth-header">
                <h1 id="register-title" class="lms-auth-title">Create your account</h1>
                <p class="lms-auth-subtitle">Join and start learning today.</p>
            </div>

            <form method="post" action="<?= View::escape($link('/register')) ?>" class="lms-auth-form" novalidate autocomplete="on">
                <?= Csrf::field() ?>

                <div class="lms-field">
                    <label for="register-name" class="lms-label">Full name</label>
                    <div class="lms-input-wrap">
                        <i class="bi bi-person lms-input-icon" aria-hidden="true"></i>
                        <input
                            type="text"
                            class="lms-input"
                            id="register-name"
                            name="name"
                            value="<?= View::escape($oldName) ?>"
                            autocomplete="name"
                            required
                            maxlength="120"
                            aria-required="true"
                            aria-describedby="register-name-error">
                    </div>
                    <p id="register-name-error" class="lms-error" role="alert" aria-live="polite"></p>
                </div>

                <div class="lms-field">
                    <label for="register-email" class="lms-label">Email</label>
                    <div class="lms-input-wrap">
                        <i class="bi bi-envelope lms-input-icon" aria-hidden="true"></i>
                        <input
                            type="email"
                            class="lms-input"
                            id="register-email"
                            name="email"
                            value="<?= View::escape($oldEmail) ?>"
                            autocomplete="email"
                            inputmode="email"
                            spellcheck="false"
                            required
                            maxlength="190"
                            aria-required="true"
                            aria-describedby="register-email-error">
                    </div>
                    <p id="register-email-error" class="lms-error" role="alert" aria-live="polite"></p>
                </div>

                <div class="lms-field">
                    <label for="register-password" class="lms-label">Password</label>
                    <div class="lms-input-wrap">
                        <i class="bi bi-key lms-input-icon" aria-hidden="true"></i>
                        <input
                            type="password"
                            class="lms-input lms-input-password"
                            id="register-password"
                            name="password"
                            autocomplete="new-password"
                            required
                            minlength="8"
                            aria-required="true"
                            aria-describedby="register-password-error register-password-strength">
                        <button
                            type="button"
                            class="lms-password-toggle"
                            data-password-toggle="register-password"
                            aria-label="Show password"
                            aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="lms-strength" id="register-password-strength" data-password-strength="register-password" aria-live="polite">
                        <span class="lms-strength-bar"></span>
                        <span class="lms-strength-bar"></span>
                        <span class="lms-strength-bar"></span>
                        <span class="lms-strength-bar"></span>
                    </div>
                    <p id="register-password-error" class="lms-error" role="alert" aria-live="polite"></p>
                    <p class="lms-hint">Minimum 8 characters. Use a mix of letters, numbers, and symbols.</p>
                </div>

                <button type="submit" class="btn btn-primary w-100 lms-auth-submit">
                    <i class="bi bi-person-plus me-1" aria-hidden="true"></i>Create account
                </button>
            </form>

            <p class="lms-auth-switch">
                Already have an account? <a href="<?= View::escape($link('/login')) ?>">Sign in</a>
            </p>
        </section>

    </div>
</div>