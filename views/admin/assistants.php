<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\View;
use App\Security\Csrf;

$assignments = $assignments ?? [];
$assistants = $assistants ?? [];
$courses = $courses ?? [];
$link = static fn(string $path): string => App::url($path);

$query = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

if ($query !== '') {
    $needle = strtolower($query);
    $assignments = array_values(array_filter($assignments, static function (array $a) use ($needle): bool {
        return str_contains(strtolower((string) ($a['assistant_name'] ?? '')), $needle)
            || str_contains(strtolower((string) ($a['assistant_email'] ?? '')), $needle)
            || str_contains(strtolower((string) ($a['course_title'] ?? '')), $needle);
    }));
}
?>
<header class="lms-admin-header">
    <div>
        <p class="lms-admin-eyebrow">Administration</p>
        <h1 class="lms-admin-title">Teacher Assistants</h1>
    </div>
    <a class="btn btn-outline-secondary" href="<?= View::escape($link('/admin')) ?>">
        <i class="bi bi-arrow-left me-1"></i>Back to admin
    </a>
</header>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="lms-panel">
            <h2 class="lms-panel-title">
                <i class="bi bi-person-plus me-2" aria-hidden="true"></i>Assign assistant
            </h2>

            <?php if (empty($assistants) || empty($courses)): ?>
                <div class="lms-empty">
                    <i class="bi bi-people" aria-hidden="true"></i>
                    <p>
                        <?php if (empty($assistants)): ?>
                            No active teacher assistants available.
                        <?php else: ?>
                            No approved courses available.
                        <?php endif; ?>
                    </p>
                </div>
            <?php else: ?>
                <form method="post" action="<?= View::escape($link('/admin/assistants')) ?>" class="lms-form-stack">
                    <?= Csrf::field() ?>

                    <div class="lms-field">
                        <label for="assign-assistant" class="lms-label">Teacher Assistant</label>
                        <select class="lms-select" id="assign-assistant" name="assistant_id" required>
                            <?php foreach ($assistants as $a): ?>
                                <option value="<?= (int) $a['id'] ?>">
                                    <?= View::escape($a['name'] ?? '') ?> — <?= View::escape($a['email'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="lms-field">
                        <label for="assign-course" class="lms-label">Course</label>
                        <select class="lms-select" id="assign-course" name="course_id" required>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?= (int) $c['id'] ?>">
                                    <?= View::escape($c['title'] ?? '') ?> — <?= View::escape($c['instructor'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button class="btn btn-primary w-100" type="submit">
                        <i class="bi bi-check2 me-1"></i>Assign
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="lms-panel">
            <div class="lms-panel-header">
                <h2 class="lms-panel-title mb-0">Current assignments</h2>
                <?php if (!empty($assignments)): ?>
                    <span class="lms-panel-meta"><?= count($assignments) ?> assignment<?= count($assignments) === 1 ? '' : 's' ?></span>
                <?php endif; ?>
            </div>

            <form method="get" action="<?= View::escape(rtrim((string) App::config('app.url', ''), '/')) ?>/index.php" class="lms-admin-search">
                <input type="hidden" name="route" value="/admin/assistants">
                <div class="lms-search">
                    <i class="bi bi-search lms-search-icon" aria-hidden="true"></i>
                    <input class="lms-search-input" type="search" name="q"
                           value="<?= View::escape($query) ?>" placeholder="Search by assistant or course" maxlength="120" aria-label="Search assignments">
                </div>
                <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search me-1"></i>Search</button>
                <?php if ($query !== ''): ?>
                    <a class="btn btn-link lms-clear" href="<?= View::escape($link('/admin/assistants')) ?>">Clear</a>
                <?php endif; ?>
            </form>

            <?php if (empty($assignments)): ?>
                <div class="lms-empty">
                    <i class="bi bi-inbox" aria-hidden="true"></i>
                    <p><?= $query !== '' ? 'No assignments match your search.' : 'No assistants assigned yet.' ?></p>
                </div>
            <?php else: ?>
                <ul class="lms-studio-list">
                    <?php foreach ($assignments as $a): ?>
                        <?php
                            $courseId = (int) ($a['course_id'] ?? 0);
                            $assistantId = (int) ($a['assistant_id'] ?? 0);
                        ?>
                        <li class="lms-studio-item">
                            <div class="lms-studio-item-main">
                                <div class="lms-studio-item-title">
                                    <?= View::escape($a['assistant_name'] ?? '') ?>
                                    <span class="lms-chip">
                                        <i class="bi bi-journal"></i>
                                        <?= View::escape($a['course_title'] ?? '') ?>
                                    </span>
                                </div>
                                <div class="small text-body-secondary"><?= View::escape($a['assistant_email'] ?? '') ?></div>
                            </div>
                            <div class="lms-studio-item-actions">
                                <form method="post"
                                      action="<?= View::escape($link('/admin/assistants/' . $courseId . '/' . $assistantId . '/remove')) ?>"
                                      class="d-inline"
                                      data-confirm="Remove this assignment?">
                                    <?= Csrf::field() ?>
                                    <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Remove assignment">
                                        <i class="bi bi-x-circle"></i>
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