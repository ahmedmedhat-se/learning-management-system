<?php
use App\Core\App;
use App\Core\Session;
use App\Core\View;
use App\Security\Csrf;

$appUrl = App::config('app.url', '');
$appName = App::config('app.name', 'LMS');
$userName = Session::get('user_name');
$role = Session::get('user_role');
$link = fn(string $path) => $appUrl . '/index.php?route=' . $path;
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="<?= View::escape($link('/')) ?>">
            <i class="bi bi-mortarboard-fill me-2"></i><?= View::escape($appName) ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="<?= View::escape($link('/courses')) ?>">Catalog</a></li>
                <?php if ($userName): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= View::escape($link('/dashboard')) ?>">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= View::escape($link('/teach')) ?>">Instructor Studio</a></li>
                    <?php if ($role === 'admin'): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= View::escape($link('/admin')) ?>">Admin</a></li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if ($userName): ?>
                    <span class="text-white-50 small d-none d-lg-inline">
                        <i class="bi bi-person-circle me-1"></i><?= View::escape($userName) ?>
                    </span>
                    <form method="post" action="<?= View::escape($link('/logout')) ?>" class="m-0">
                        <?= Csrf::field() ?>
                        <button class="btn btn-outline-light btn-sm" type="submit">
                            <i class="bi bi-box-arrow-right me-1"></i>Sign out
                        </button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-outline-light btn-sm" href="<?= View::escape($link('/login')) ?>">Sign in</a>
                    <a class="btn btn-primary btn-sm" href="<?= View::escape($link('/register')) ?>">Create account</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>