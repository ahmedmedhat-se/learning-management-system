<?php $t = '<input type="hidden" name="_csrf" value="' . e(Lumina\Csrf::token()) . '">'; ?>
<?php if ($course): ?><h1><?= e($course['title']) ?></h1><p>Status: <?= e($course['status']) ?></p>
<form method="post" action="<?= e($url("/instructor/courses/{$course['id']}/publish")) ?>"><?= $t ?><button><?= $course['status'] === 'published' ? 'Unpublish' : 'Publish' ?></button></form>
<ol><?php foreach ($lessons as $l): ?><li><a href="<?= e($url("/instructor/courses/{$course['id']}/lessons/{$l['id']}")) ?>">Edit <?= e($l['title']) ?></a></li><?php endforeach ?></ol>
<h2>Add a lesson</h2><form class="stack" method="post"><?= $t ?><label for="t">Title</label><input id="t" name="title" required maxlength="190"><label for="d">Content</label><textarea id="d" name="body" rows="8" required></textarea><button>Add lesson</button></form>
<?php else: ?><h1>Your courses</h1><ul class="rows"><?php foreach ($list as $c): ?><li><a href="<?= e($url("/instructor/courses/{$c['id']}")) ?>"><?= e($c['title']) ?></a><p><?= e($c['status']) ?></p></li><?php endforeach ?></ul>
<h2>New course</h2><form class="stack" method="post"><?= $t ?><label for="t">Title</label><input id="t" name="title" required maxlength="190"><label for="d">Description</label><textarea id="d" name="body" rows="4" required></textarea><button>Create course</button></form><?php endif ?>
