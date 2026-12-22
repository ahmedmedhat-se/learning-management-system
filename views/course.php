<h1><?= e($course['title']) ?></h1><p><?= e($course['description']) ?></p>
<?php if ($enrolled): ?><a class="button" href="<?= e($url("/courses/{$course['slug']}/learn")) ?>">Continue course</a>
<?php else: ?><form method="post" action="<?= e($url("/courses/{$course['slug']}/enroll")) ?>"><input type="hidden" name="_csrf" value="<?= e(Lumina\Csrf::token()) ?>"><button>Enroll</button></form><?php endif ?>
<h2>Lessons</h2><ol><?php foreach ($lessons as $l): ?><li><?= e($l['module'] . ': ' . $l['title']) ?></li><?php endforeach ?></ol>
