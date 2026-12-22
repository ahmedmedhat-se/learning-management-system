<h1>Courses</h1>
<form class="search" action="<?= e($url('/courses')) ?>"><label for="q">Search by title</label><input id="q" name="q" value="<?= e($q) ?>"><button>Search</button></form>
<ul class="rows"><?php foreach ($list as $c): ?><li><a href="<?= e($url('/courses/' . $c['slug'])) ?>"><?= e($c['title']) ?></a><p><?= e($c['description']) ?></p></li><?php endforeach ?></ul>
<?php if (!$list): ?><p>No courses match. Try a shorter search.</p><?php endif ?>
