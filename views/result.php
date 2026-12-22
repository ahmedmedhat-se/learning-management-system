<h1><?= e($r['title']) ?>: <?= $r['passed'] ? 'Passed' : 'Not passed' ?></h1><p>Score <?= e($r['score']) ?>%</p>
<ul class="rows"><?php foreach ($r['rows'] as $x): ?><li><strong><?= e($x['question_text']) ?></strong><p><?= $x['is_correct'] ? 'Correct' : 'Incorrect' ?>. Your answer: <?= e($x['picked'] ?? 'none') ?>. Correct answer: <?= e($x['correct']) ?></p></li><?php endforeach ?></ul>
<a href="<?= e($url('/dashboard')) ?>">Back to my learning</a>
