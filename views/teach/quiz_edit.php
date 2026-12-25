<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\View;
use App\Security\Csrf;

$quiz = $quiz ?? [];
$questions = $questions ?? [];
$link = static fn(string $path): string => App::url($path);
$qid = (int) ($quiz['id'] ?? 0);
?>
<header class="lms-studio-header">
    <div>
        <p class="lms-studio-eyebrow">Instructor Studio</p>
        <h1 class="lms-studio-title"><?= View::escape($quiz['title'] ?? '') ?></h1>
        <p class="lms-studio-copy"><?= View::escape($quiz['description'] ?? '') ?></p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= View::escape($link('/teach/quizzes')) ?>">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</header>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="lms-panel">
            <h2 class="lms-panel-title"><i class="bi bi-plus-circle me-2" aria-hidden="true"></i>Add question</h2>
            <form method="post"
                  action="<?= View::escape($link('/teach/quizzes/' . $qid . '/questions')) ?>"
                  class="lms-form-stack" novalidate>
                <?= Csrf::field() ?>

                <div class="lms-field">
                    <label for="q-text" class="lms-label">Question</label>
                    <textarea class="lms-input lms-textarea" id="q-text" name="question" rows="3" required></textarea>
                </div>

                <?php foreach (['A', 'B', 'C', 'D'] as $letter): ?>
                    <div class="lms-field">
                        <label for="opt-<?= $letter ?>" class="lms-label">Option <?= $letter ?></label>
                        <input class="lms-input" id="opt-<?= $letter ?>" name="option_<?= strtolower($letter) ?>"
                               type="text" maxlength="255" required>
                    </div>
                <?php endforeach; ?>

                <div class="lms-field">
                    <label for="correct-option" class="lms-label">Correct option</label>
                    <select class="lms-select" id="correct-option" name="correct_option" required>
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="C">C</option>
                        <option value="D">D</option>
                    </select>
                </div>

                <button class="btn btn-primary w-100" type="submit">
                    <i class="bi bi-plus-circle me-1"></i>Add question
                </button>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="lms-panel">
            <div class="lms-panel-header">
                <h2 class="lms-panel-title mb-0">Questions</h2>
                <span class="lms-panel-meta"><?= count($questions) ?> question<?= count($questions) === 1 ? '' : 's' ?></span>
            </div>

            <?php if (empty($questions)): ?>
                <div class="lms-empty">
                    <i class="bi bi-patch-question" aria-hidden="true"></i>
                    <p>No questions yet. Add the first one on the left.</p>
                </div>
            <?php else: ?>
                <ul class="lms-studio-list">
                    <?php foreach ($questions as $index => $q): ?>
                        <?php $qqid = (int) ($q['id'] ?? 0); ?>
                        <li class="lms-studio-item">
                            <div class="lms-studio-item-main">
                                <div class="lms-studio-item-title">
                                    <?= (int) $index + 1 ?>. <?= View::escape($q['question'] ?? '') ?>
                                </div>
                                <div class="small text-body-secondary">
                                    A) <?= View::escape($q['option_a'] ?? '') ?> ·
                                    B) <?= View::escape($q['option_b'] ?? '') ?> ·
                                    C) <?= View::escape($q['option_c'] ?? '') ?> ·
                                    D) <?= View::escape($q['option_d'] ?? '') ?>
                                    · Correct: <strong><?= View::escape($q['correct_option'] ?? '') ?></strong>
                                </div>
                            </div>
                            <div class="lms-studio-item-actions">
                                <form method="post"
                                      action="<?= View::escape($link('/teach/quizzes/' . $qid . '/questions/' . $qqid . '/delete')) ?>"
                                      class="d-inline" data-confirm="Delete this question?">
                                    <?= Csrf::field() ?>
                                    <button class="btn btn-sm btn-outline-danger" type="submit">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>