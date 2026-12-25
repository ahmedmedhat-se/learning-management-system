<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\View;
use App\Security\Csrf;

$courses = $courses ?? [];
$quizzesByCourse = $quizzesByCourse ?? [];
$link = static fn(string $path): string => App::url($path);
?>
<header class="lms-studio-header">
    <div>
        <p class="lms-studio-eyebrow">Instructor Studio</p>
        <h1 class="lms-studio-title">Quizzes</h1>
        <p class="lms-studio-copy">Create quizzes and add questions to your courses.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= View::escape($link('/teach')) ?>">
        <i class="bi bi-arrow-left me-1"></i>Back to studio
    </a>
</header>

<?php if (empty($courses)): ?>
    <div class="lms-empty lms-empty-lg">
        <i class="bi bi-journal-x" aria-hidden="true"></i>
        <h2 class="h5 fw-semibold mb-1">No courses yet</h2>
        <p>Create a course first, then add quizzes to it.</p>
        <a class="btn btn-primary btn-sm" href="<?= View::escape($link('/teach')) ?>">Go to studio</a>
    </div>
<?php else: ?>

    <div class="lms-panel mb-4">
        <h2 class="lms-panel-title"><i class="bi bi-plus-circle me-2" aria-hidden="true"></i>Create quiz</h2>
        <form method="post" action="<?= View::escape($link('/teach/quizzes')) ?>" class="lms-form-stack" novalidate>
            <?= Csrf::field() ?>
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label for="quiz-course" class="lms-label">Course</label>
                    <select class="lms-select" id="quiz-course" name="course_id" required>
                        <?php foreach ($courses as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= View::escape($c['title'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label for="quiz-title" class="lms-label">Quiz title</label>
                    <input class="lms-input" id="quiz-title" name="title" type="text" maxlength="180" required>
                </div>
                <div class="col-12 col-md-4">
                    <label for="quiz-description" class="lms-label">Description</label>
                    <input class="lms-input" id="quiz-description" name="description" type="text" maxlength="500">
                </div>
            </div>
            <button class="btn btn-primary" type="submit">
                <i class="bi bi-plus-circle me-1"></i>Create quiz
            </button>
        </form>
    </div>

    <?php foreach ($courses as $course): ?>
        <?php
            $cid = (int) $course['id'];
            $quizzes = $quizzesByCourse[$cid] ?? [];
        ?>
        <div class="lms-panel mb-4">
            <div class="lms-panel-header">
                <h2 class="lms-panel-title mb-0"><?= View::escape($course['title'] ?? '') ?></h2>
                <span class="lms-panel-meta"><?= count($quizzes) ?> quiz<?= count($quizzes) === 1 ? '' : 'zes' ?></span>
            </div>

            <?php if (empty($quizzes)): ?>
                <div class="lms-empty">
                    <i class="bi bi-patch-question" aria-hidden="true"></i>
                    <p>No quizzes for this course yet.</p>
                </div>
            <?php else: ?>
                <ul class="lms-studio-list">
                    <?php foreach ($quizzes as $q): ?>
                        <?php $qid = (int) $q['id']; ?>
                        <li class="lms-studio-item">
                            <div class="lms-studio-item-main">
                                <div class="lms-studio-item-title"><?= View::escape($q['title'] ?? '') ?></div>
                                <div class="small text-body-secondary"><?= View::escape($q['description'] ?? '') ?></div>
                            </div>
                            <div class="lms-studio-item-actions">
                                <a class="btn btn-sm btn-outline-primary"
                                   href="<?= View::escape($link('/teach/quizzes/' . $qid)) ?>">
                                    <i class="bi bi-pencil me-1"></i>Edit
                                </a>
                                <form method="post"
                                      action="<?= View::escape($link('/teach/quizzes/' . $qid . '/delete')) ?>"
                                      class="d-inline" data-confirm="Delete this quiz and all its questions?">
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
    <?php endforeach; ?>

<?php endif; ?>