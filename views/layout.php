<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lumina</title>
<link rel="stylesheet" href="<?= e($url('/assets/app.css')) ?>"><script src="<?= e($url('/assets/app.js')) ?>" defer></script></head><body>
<a class="skip" href="#main">Skip to content</a>
<header><a class="brand" href="<?= e($url('/')) ?>">Lumina</a><nav aria-label="Main">
<a href="<?= e($url('/courses')) ?>">Courses</a>
<?php if ($me): ?><a href="<?= e($url('/dashboard')) ?>">My learning</a><?php if ($me['role'] !== 'student'): ?><a href="<?= e($url('/instructor/courses')) ?>">Teach</a><?php endif ?>
<?php if ($me['role'] === 'admin'): ?><a href="<?= e($url('/admin')) ?>">Admin</a><?php endif ?>
<form method="post" action="<?= e($url('/logout')) ?>"><input type="hidden" name="_csrf" value="<?= e(Lumina\Csrf::token()) ?>"><button class="quiet">Sign out</button></form>
<?php else: ?><a href="<?= e($url('/login')) ?>">Sign in</a><a href="<?= e($url('/register')) ?>">Register</a><?php endif ?>
<button class="quiet" id="theme" type="button">Change theme</button></nav></header>
<main id="main"><?= $body ?></main></body></html>
