<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Request;
use App\Core\Role;
use App\Core\Session;
use App\Core\View;
use App\Security\Csrf;

$appName = (string) App::config('app.name', 'LMS');
$appUrl = rtrim((string) App::config('app.url', ''), '/');
$pageTitle = $title ?? $appName;
$pageContent = $content ?? '';
$link = static fn(string $path): string => App::url($path);

$isLoggedIn = Session::get('user_id') !== null;
$userRole = $isLoggedIn ? (string) Session::get('user_role', Role::STUDENT) : '';
$userStatus = $isLoggedIn ? (string) Session::get('user_status', Role::STATUS_PENDING) : '';
$isActive = $isLoggedIn && $userStatus === Role::STATUS_ACTIVE;

$roleColumn = $isActive
    ? Role::footerColumns($userRole)
    : [
        'heading' => 'Platform',
        'items' => [
            ['path' => '/courses', 'label' => 'Course catalog'],
            ['path' => '/login', 'label' => 'Sign in'],
            ['path' => '/register', 'label' => 'Create account'],
        ],
    ];

$accountColumn = $isActive
    ? Role::footerAccount($userRole)
    : [
        'heading' => 'Account',
        'items' => [
            ['path' => '/login', 'label' => 'Sign in'],
            ['path' => '/register', 'label' => 'Create account'],
        ],
    ];

$roleLabel = $isActive ? Role::label($userRole) : 'Guest';

$noindexPaths = [
    '/login', '/register', '/pending', '/verify-notice', '/suspended',
    '/verify-email', '/forgot-password', '/reset-password',
    '/admin', '/admin/approvals', '/admin/assistants', '/admin/audit',
    '/profile',
];
$currentPath = (new Request())->path();
$noindex = in_array($currentPath, $noindexPaths, true);
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= Csrf::token() ?>">
    <?php if ($noindex): ?>
        <meta name="robots" content="noindex">
    <?php endif; ?>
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
                    <a class="lms-footer-brand" href="<?= View::escape($link('/')) ?>" aria-label="<?= View::escape($appName) ?> home">
                        <span class="lms-footer-mark" aria-hidden="true">
                            <i class="bi bi-mortarboard-fill"></i>
                        </span>
                        <span><?= View::escape($appName) ?></span>
                    </a>
                    <p class="lms-footer-tagline">
                        A secure, modern learning platform for students, instructors, and administrators.
                    </p>
                    <div class="lms-footer-badges" aria-hidden="true">
                        <span class="lms-chip"><i class="bi bi-shield-check"></i>CSRF protected</span>
                        <span class="lms-chip"><i class="bi bi-lock"></i>Argon2id</span>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <h2 class="lms-footer-heading"><?= View::escape($roleColumn['heading']) ?></h2>
                    <ul class="lms-footer-links">
                        <?php foreach ($roleColumn['items'] as $item): ?>
                            <li>
                                <a href="<?= View::escape($link($item['path'])) ?>">
                                    <?= View::escape($item['label']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="col-6 col-lg-2">
                    <h2 class="lms-footer-heading"><?= View::escape($accountColumn['heading']) ?></h2>
                    <ul class="lms-footer-links">
                        <?php foreach ($accountColumn['items'] as $item): ?>
                            <li>
                                <?php if (($item['method'] ?? 'get') === 'post'): ?>
                                    <form method="post" action="<?= View::escape($link($item['path'])) ?>" class="m-0">
                                        <?= Csrf::field() ?>
                                        <button type="submit" class="lms-footer-link-btn">
                                            <?= View::escape($item['label']) ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <a href="<?= View::escape($link($item['path'])) ?>">
                                        <?= View::escape($item['label']) ?>
                                    </a>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="col-12 col-lg-3">
                    <h2 class="lms-footer-heading">Signed in as</h2>
                    <?php if ($isLoggedIn && $isActive): ?>
                        <p class="lms-footer-role">
                            <span class="lms-footer-role-badge lms-footer-role-badge-<?= View::escape($userRole) ?>">
                                <i class="bi bi-<?= View::escape($userRole === 'admin' ? 'shield-lock' : ($userRole === 'instructor' ? 'easel' : 'mortarboard')) ?>" aria-hidden="true"></i>
                                <?= View::escape($roleLabel) ?>
                            </span>
                        </p>
                        <p class="lms-footer-role-copy">
                            <?php if ($userRole === Role::ADMIN): ?>
                                Manage users, approve pending accounts, and oversee the platform.
                            <?php elseif ($userRole === Role::INSTRUCTOR): ?>
                                Create courses, publish lessons, and build quizzes.
                            <?php else: ?>
                                Enroll in courses, take quizzes, and track your progress.
                            <?php endif; ?>
                        </p>
                    <?php elseif ($isLoggedIn): ?>
                        <p class="lms-footer-role">
                            <span class="lms-footer-role-badge lms-footer-role-badge-pending">
                                <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                                <?= View::escape(ucfirst($userStatus)) ?>
                            </span>
                        </p>
                        <p class="lms-footer-role-copy">
                            Your account is awaiting approval. You will gain access once an administrator activates it.
                        </p>
                    <?php else: ?>
                        <p class="lms-footer-role-copy">
                            You are browsing as a guest. Sign in to enroll in courses and track your progress.
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <hr class="lms-footer-divider">

            <div class="lms-footer-bottom">
                <span>&copy; <?= date('Y') ?> <?= View::escape($appName) ?>. All rights reserved.</span>
                <span class="lms-footer-meta">
                    <i class="bi bi-hdd-network" aria-hidden="true"></i>
                    <?= View::escape(PHP_OS_FAMILY) ?> · PHP <?= View::escape(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?>
                </span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="<?= View::escape($appUrl) ?>/assets/js/app.js" defer></script>
</body>

</html>