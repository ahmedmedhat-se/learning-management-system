<h1><?= e($quiz['title']) ?></h1>
<?php $token = '<input type="hidden" name="_csrf" value="' . e(Lumina\Csrf::token()) . '">'; if (!$attempt): ?>
<p><?= count($questions) ?> questions. Pass mark <?= (int)$quiz['pass_percentage'] ?>%. Time limit <?= (int)$quiz['time_limit_minutes'] ?> minutes. Attempts left: <?= max(0, $quiz['max_attempts'] - $used) ?>.</p>
<?php if ($used < $quiz['max_attempts']): ?><form method="post"><?= $token ?><input type="hidden" name="start" value="1"><button>Start quiz</button></form><?php endif ?>
<?php else: ?><form method="post" id="quiz" data-key="quiz-<?= (int)$attempt['id'] ?>" data-seconds="<?= $quiz['time_limit_minutes'] ? max(0, $attempt['started_at'] + $quiz['time_limit_minutes'] * 60 - time()) : 0 ?>"><?= $token ?>
<p><span id="step" aria-live="polite"></span> <span id="clock" role="timer"></span></p>
<?php foreach ($questions as $q): ?><fieldset><legend><?= e($q['question_text']) ?></legend><?php foreach ($q['options'] as $o): ?>
<label><input type="radio" name="a[<?= (int)$q['id'] ?>]" value="<?= (int)$o['id'] ?>"> <?= e($o['option_text']) ?></label><br><?php endforeach ?></fieldset><?php endforeach ?>
<p><button type="button" id="prev" class="quiet">Previous</button> <button type="button" id="next">Next</button> <button id="send">Submit quiz</button></p></form>
<dialog id="confirm"><p>Submit your answers? You cannot change them afterwards.</p><button type="button" id="yes">Submit</button> <button type="button" id="no" class="quiet">Keep working</button></dialog><?php endif ?>
