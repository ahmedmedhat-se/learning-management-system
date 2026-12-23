<?php

use App\Core\App;
use App\Core\View;
use App\Security\Csrf;

$appName = App::config('app.name', 'LMS');
$appUrl = App::config('app.url', '');
$pageTitle = $title ?? $appName;
$pageContent = $content ?? '';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= Csrf::token() ?>">
    <title><?= View::escape($pageTitle) ?> · <?= View::escape($appName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= View::escape($appUrl) ?>/assets/css/app.css" rel="stylesheet">
</head>

<body class="bg-body-tertiary">
    <?php require App::basePath('views/partials/navbar.php'); ?>

    <main class="container py-4 py-lg-5">
        <?php require App::basePath('views/partials/flash.php'); ?>
        <?= $pageContent ?>
    </main>

    <footer class="lms-footer mt-auto">
        <div class="container py-5">
            <div class="row g-4 align-items-start">
                <div class="col-12 col-lg-4">
                    <a class="lms-footer-brand" href="<?= View::escape($appUrl) ?>/index.php?route=/" aria-label="<?= View::escape($appName) ?> home">
                        <span class="lms-footer-mark" aria-hidden="true">
                            <i class="bi bi-mortarboard-fill"></i>
                        </span>
                        <span><?= View::escape($appName) ?></span>
                    </a>
                    <p class="lms-footer-tagline">
                        A secure, modern learning platform built with PHP 8, MySQL, and Bootstrap 5.
                    </p>
                    <div class="lms-footer-badges" aria-hidden="true">
                        <span class="lms-chip"><i class="bi bi-shield-check"></i>CSRF protected</span>
                        <span class="lms-chip"><i class="bi bi-lock"></i>Argon2id</span>
                    </div>
                </div>

                <div class="col-6 col-lg-2">
                    <h2 class="lms-footer-heading">Platform</h2>
                    <ul class="lms-footer-links">
                        <li><a href="<?= View::escape($appUrl) ?>/index.php?route=/courses">Catalog</a></li>
                        <li><a href="<?= View::escape($appUrl) ?>/index.php?route=/dashboard">Dashboard</a></li>
                        <li><a href="<?= View::escape($appUrl) ?>/index.php?route=/teach">Instructor Studio</a></li>
                    </ul>
                </div>

                <div class="col-6 col-lg-2">
                    <h2 class="lms-footer-heading">Account</h2>
                    <ul class="lms-footer-links">
                        <li><a href="<?= View::escape($appUrl) ?>/index.php?route=/login">Sign in</a></li>
                        <li><a href="<?= View::escape($appUrl) ?>/index.php?route=/register">Create account</a></li>
                    </ul>
                </div>

                <div class="col-12 col-lg-4">
                    <h2 class="lms-footer-heading">Stack</h2>
                    <ul class="lms-footer-stack">
                        <li><i class="bi bi-filetype-php" aria-hidden="true"></i>PHP 8 · strict types</li>
                        <li><i class="bi bi-database" aria-hidden="true"></i>MySQL · PDO prepared statements</li>
                        <li><i class="bi bi-bootstrap" aria-hidden="true"></i>Bootstrap 5 · responsive UI</li>
                        <li><i class="bi bi-shield-lock" aria-hidden="true"></i>Session · CSRF · output escaping</li>
                    </ul>
                </div>
            </div>

            <hr class="lms-footer-divider">

            <div class="lms-footer-bottom">
                <span>&copy; <?= date('Y') ?> <?= View::escape($appName) ?>. All rights reserved.</span>
                <span class="lms-footer-meta">
                    <i class="bi bi-hdd-network" aria-hidden="true"></i>
                    Running on <?= View::escape(PHP_OS_FAMILY) ?> · PHP <?= View::escape(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?>
                </span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="<?= View::escape($appUrl) ?>/assets/js/app.js" defer></script>
</body>

</html>