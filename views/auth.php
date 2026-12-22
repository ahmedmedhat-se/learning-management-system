<h1><?= $reg ? 'Create your account' : 'Sign in' ?></h1>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
<form class="stack" method="post"><input type="hidden" name="_csrf" value="<?= e(Lumina\Csrf::token()) ?>">
<?php if ($reg): ?><label for="n">Name</label><input id="n" name="name" required maxlength="100" autocomplete="name"><?php endif ?>
<label for="m">Email</label><input id="m" type="email" name="email" required autocomplete="email">
<label for="p">Password</label><input id="p" type="password" name="password" required minlength="8" autocomplete="<?= $reg ? 'new-password' : 'current-password' ?>">
<button><?= $reg ? 'Create account' : 'Sign in' ?></button></form>
