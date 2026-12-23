<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Security\Csrf;

$appUrl = rtrim((string) App::config('app.url', ''), '/');
$appName = (string) App::config('app.name', 'LMS');
$userName = Session::get('user_name');
$userRole = Session::get('user_role');
$currentPath = (new Request())->path();

$link = static fn(string $path): string => $appUrl . '/index.php?route=' . rawurlencode('/' . ltrim($path, '/'));

$isActive = static function (string $path) use ($currentPath): bool {
    $path = '/' . trim($path, '/');
    if ($path === '/') {
        return $currentPath === '/';
    }
    return $currentPath === $path || str_starts_with($currentPath, $path . '/');
};

$initials = '?';
if (is_string($userName) && $userName !== '') {
    $parts = preg_split('/\s+/', trim($userName)) ?: [];
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last = count($parts) > 1 ? mb_substr((string) end($parts), 0, 1) : '';
    $initials = mb_strtoupper($first . $last) ?: '?';
}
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
                        <i class="bi bi-collection me-1 d-lg-none"></i>Catalog
                    </a>
                </li>

                <?php if (is_string($userName) && $userName !== ''): ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $isActive('/dashboard') ? ' active' : '' ?>"
                           href="<?= View::escape($link('/dashboard')) ?>"
                           <?= $isActive('/dashboard') ? 'aria-current="page"' : '' ?>>
                            <i class="bi bi-speedometer2 me-1 d-lg-none"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= $isActive('/teach') ? ' active' : '' ?>"
                           href="<?= View::escape($link('/teach')) ?>"
                           <?= $isActive('/teach') ? 'aria-current="page"' : '' ?>>
                            <i class="bi bi-easel me-1 d-lg-none"></i>Instructor Studio
                        </a>
                    </li>
                    <?php if ($userRole === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $isActive('/admin') ? ' active' : '' ?>"
                               href="<?= View::escape($link('/admin')) ?>"
                               <?= $isActive('/admin') ? 'aria-current="page"' : '' ?>>
                                <i class="bi bi-shield-lock me-1 d-lg-none"></i>Admin
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-2 lms-nav-actions">
                <?php if (is_string($userName) && $userName !== ''): ?>

                    <div class="dropdown">
                        <button class="btn lms-user-btn dropdown-toggle"
                                type="button"
                                id="userMenu"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                                aria-haspopup="true">
                            <span class="lms-avatar" aria-hidden="true"><?= View::escape($initials) ?></span>
                            <span class="lms-user-name d-none d-lg-inline"><?= View::escape($userName) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end lms-dropdown" aria-labelledby="userMenu">
                            <li class="lms-dropdown-header">
                                <div class="fw-semibold text-truncate"><?= View::escape($userName) ?></div>
                                <div class="small text-body-secondary text-capitalize">
                                    <?= View::escape((string) ($userRole ?? 'member')) ?>
                                </div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="<?= View::escape($link('/dashboard')) ?>">
                                    <i class="bi bi-speedometer2 me-2"></i>Dashboard
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?= View::escape($link('/teach')) ?>">
                                    <i class="bi bi-easel me-2"></i>Instructor Studio
                                </a>
                            </li>
                            <?php if ($userRole === 'admin'): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= View::escape($link('/admin')) ?>">
                                        <i class="bi bi-shield-lock me-2"></i>Administration
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="post" action="<?= View::escape($link('/logout')) ?>" class="m-0">
                                    <?= Csrf::field() ?>
                                    <button class="dropdown-item text-danger" type="submit">
                                        <i class="bi bi-box-arrow-right me-2"></i>Sign out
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
                        <i class="bi bi-person-plus me-1"></i>Create account
                    </a>

                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>