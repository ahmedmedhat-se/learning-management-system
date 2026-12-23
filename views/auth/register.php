<?php
use App\Core\App;
use App\Core\View;
use App\Security\Csrf;

$appUrl = App::config('app.url', '');
$link = fn(string $path) => $appUrl . '/index.php?route=' . $path;
?>
<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-5">
        <div class="card border-0 shadow-lg">
            <div class="card-body p-4 p-lg-5">
                <h1 class="h3 fw-semibold mb-1">Create your account</h1>
                <p class="text-body-secondary mb-4">Join and start learning today.</p>

                <form method="post" action="<?= View::escape($link('/register')) ?>" novalidate>
                    <?= Csrf::field() ?>
                    <div class="mb-3">
                        <label for="name" class="form-label">Full name</label>
                        <input type="text" class="form-control" id="name" name="name" autocomplete="name" required maxlength="120">
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" autocomplete="email" required maxlength="190">
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" autocomplete="new-password" required minlength="8">
                        <div class="form-text">Minimum 8 characters.</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Create account</button>
                </form>

                <p class="text-center text-body-secondary mt-4 mb-0">
                    Already have an account? <a href="<?= View::escape($link('/login')) ?>">Sign in</a>
                </p>
            </div>
        </div>
    </div>
</div>