<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\User;
use App\Security\Csrf;

$appUrl = rtrim((string) App::config('app.url', ''), '/');
$appName = (string) App::config('app.name', 'LMS');
$userName = Session::get('user_name');
$userRole = Session::get('user_role');
$currentPath = (new Request())->path();

$user = [];
$avatarUrl = null;
$initials = '?';

if (Session::get('user_id')) {
    $user = User::find((int) Session::get('user_id')) ?: [];
    $avatarUrl = User::avatarUrl($user['avatar'] ?? null);
}

if (is_string($userName) && $userName !== '') {
    $parts = preg_split('/\s+/', trim($userName)) ?: [];
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last = count($parts) > 1 ? mb_substr((string) end($parts), 0, 1) : '';
    $initials = mb_strtoupper($first . $last) ?: '?';
}

$link = static fn(string $path): string => $appUrl . '/index.php?route=' . rawurlencode('/' . ltrim($path, '/'));

$isActive = static function (string $path) use ($currentPath): bool {
    $path = '/' . trim($path, '/');
    if ($path === '/') {
        return $currentPath === '/';
    }
    return $currentPath === $path || str_starts_with($currentPath, $path . '/');
};

$isLoggedIn = is_string($userName) && $userName !== '';
?>
<nav class="navbar navbar-expand-lg navbar-dark lms-navbar sticky-top" aria-label="Primary navigation">
    <div class="container">

        <a class="navbar-brand lms-brand" href="<?= View::escape($link('/')) ?>">
            <span class="lms-brand-mark" aria-hidden="true">
                <i class="bi bi-mortarboard-fill"></i>
            </span>
            <span class="lms-brand-text"><?= View::escape($appName) ?></span>
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 lms-nav">
                <li class="nav-item">
                    <a class="nav-link<?= $isActive('/courses') ? ' active' : '' ?>"
                       href="<?= View::escape($link('/courses')) ?>"
                       <?= $isActive('/courses') ? 'aria-current="page"' : '' ?>>
                        <i class="bi bi-collection me-1 d-lg-none" aria-hidden="true"></i>Catalog
                    </a>
                </li>

                <?php if ($isLoggedIn): ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $isActive('/dashboard') ? ' active' : '' ?>"
                           href="<?= View::escape($link('/dashboard')) ?>"
                           <?= $isActive('/dashboard') ? 'aria-current="page"' : '' ?>>
                            <i class="bi bi-speedometer2 me-1 d-lg-none" aria-hidden="true"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= $isActive('/teach') ? ' active' : '' ?>"
                           href="<?= View::escape($link('/teach')) ?>"
                           <?= $isActive('/teach') ? 'aria-current="page"' : '' ?>>
                            <i class="bi bi-easel me-1 d-lg-none" aria-hidden="true"></i>Instructor Studio
                        </a>
                    </li>
                    <?php if ($userRole === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $isActive('/admin') ? ' active' : '' ?>"
                               href="<?= View::escape($link('/admin')) ?>"
                               <?= $isActive('/admin') ? 'aria-current="page"' : '' ?>>
                                <i class="bi bi-shield-lock me-1 d-lg-none" aria-hidden="true"></i>Admin
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-2 lms-nav-actions">
                <?php if ($isLoggedIn): ?>

                    <div class="dropdown">
                        <button class="btn lms-user-btn dropdown-toggle"
                                type="button"
                                id="userMenu"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                                aria-haspopup="true"
                                aria-label="Account menu for <?= View::escape($userName) ?>">
                            <?php if ($avatarUrl): ?>
                                <span class="lms-avatar lms-avatar-img" aria-hidden="true">
                                    <img src="<?= View::escape($avatarUrl) ?>" alt="">
                                </span>
                            <?php else: ?>
                                <span class="lms-avatar" aria-hidden="true"><?= View::escape($initials) ?></span>
                            <?php endif; ?>
                            <span class="lms-user-name d-none d-lg-inline"><?= View::escape($userName) ?></span>
                        </button>

                        <ul class="dropdown-menu dropdown-menu-end lms-dropdown" aria-labelledby="userMenu">
                            <li class="lms-dropdown-header">
                                <div class="d-flex align-items-center gap-2">
                                    <?php if ($avatarUrl): ?>
                                        <span class="lms-avatar lms-avatar-img" aria-hidden="true">
                                            <img src="<?= View::escape($avatarUrl) ?>" alt="">
                                        </span>
                                    <?php else: ?>
                                        <span class="lms-avatar" aria-hidden="true"><?= View::escape($initials) ?></span>
                                    <?php endif; ?>
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-truncate"><?= View::escape($userName) ?></div>
                                        <div class="small text-body-secondary text-capitalize">
                                            <?= View::escape((string) ($userRole ?? 'member')) ?>
                                        </div>
                                    </div>
                                </div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="<?= View::escape($link('/profile')) ?>">
                                    <i class="bi bi-person-circle me-2" aria-hidden="true"></i>My profile
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?= View::escape($link('/dashboard')) ?>">
                                    <i class="bi bi-speedometer2 me-2" aria-hidden="true"></i>Dashboard
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?= View::escape($link('/teach')) ?>">
                                    <i class="bi bi-easel me-2" aria-hidden="true"></i>Instructor Studio
                                </a>
                            </li>
                            <?php if ($userRole === 'admin'): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= View::escape($link('/admin')) ?>">
                                        <i class="bi bi-shield-lock me-2" aria-hidden="true"></i>Administration
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="post" action="<?= View::escape($link('/logout')) ?>" class="m-0">
                                    <?= Csrf::field() ?>
                                    <button class="dropdown-item text-danger" type="submit">
                                        <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Sign out
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>

                <?php else: ?>

                    <a class="btn btn-link lms-link-btn" href="<?= View::escape($link('/login')) ?>">
                        Sign in
                    </a>
                    <a class="btn btn-primary btn-sm lms-cta" href="<?= View::escape($link('/register')) ?>">
                        <i class="bi bi-person-plus me-1" aria-hidden="true"></i>Create account
                    </a>

                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>