<?php
use App\Core\App;
use App\Core\View;
use App\Security\Csrf;

$quiz = $quiz ?? [];
$questions = $questions ?? [];
$appUrl = App::config('app.url', '');
$link = fn(string $path) => $appUrl . '/index.php?route=' . $path;
$quizId = (int) ($quiz['id'] ?? 0);
?>
<div class="card border-0 shadow-sm">
    <div class="card-body p-4 p-lg-5">
        <h1 class="h3 fw-semibold mb-1"><?= View::escape($quiz['title'] ?? 'Untitled quiz') ?></h1>
        <p class="text-body-secondary"><?= View::escape($quiz['description'] ?? '') ?></p>

        <?php if (empty($questions)): ?>
            <div class="alert alert-light border text-body-secondary mb-0">No questions in this quiz.</div>
        <?php else: ?>
            <form method="post" action="<?= View::escape($link('/quizzes/' . $quizId . '/submit')) ?>">
                <?= Csrf::field() ?>

                <?php foreach ($questions as $index => $question): ?>
                    <?php $qid = (int) ($question['id'] ?? 0); ?>
                    <fieldset class="mb-4 p-3 border rounded-3">
                        <legend class="fs-6 fw-semibold mb-3">
                            <?= (int) $index + 1 ?>. <?= View::escape($question['question'] ?? '') ?>
                        </legend>
                        <?php foreach (['A', 'B', 'C', 'D'] as $option): ?>
                            <?php $field = 'option_' . strtolower($option); ?>
                            <div class="form-check">
                                <input class="form-check-input" type="radio"
                                       name="answers[<?= $qid ?>]"
                                       id="q<?= $qid ?>_<?= $option ?>"
                                       value="<?= $option ?>" required>
                                <label class="form-check-label" for="q<?= $qid ?>_<?= $option ?>">
                                    <?= View::escape($question[$field] ?? '') ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </fieldset>
                <?php endforeach; ?>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-send me-1"></i>Submit answers
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>