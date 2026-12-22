<h1>Hello, <?= e($me['name']) ?></h1>
<ul class="rows"><?php foreach ($list as $c): ?><li><a href="<?= e($url("/courses/{$c['slug']}/learn")) ?>"><?= e($c['title']) ?></a>
<p><?= (int)$c['done'] ?> of <?= (int)$c['total'] ?> lessons complete</p><progress value="<?= (int)$c['done'] ?>" max="<?= max(1, (int)$c['total']) ?>" aria-label="Progress"></progress></li><?php endforeach ?></ul>
<?php if (!$list): ?><p>You have no courses yet. <a href="<?= e($url('/courses')) ?>">Browse courses</a></p><?php endif ?>
