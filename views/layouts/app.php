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

    <footer class="border-top py-4 mt-5 bg-body">
        <div class="container d-flex flex-wrap justify-content-between align-items-center small text-body-secondary">
            <span>&copy; <?= date('Y') ?> <?= View::escape($appName) ?></span>
            <span>Secure by design · PHP 8 · MySQL</span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="<?= View::escape($appUrl) ?>/assets/js/app.js" defer></script>
</body>
</html>