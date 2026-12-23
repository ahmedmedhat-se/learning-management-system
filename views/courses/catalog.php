<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Role;
use App\Core\Session;
use App\Core\View;

$courses = $courses ?? [];
$appUrl = rtrim((string) App::config('app.url', ''), '/');
$link = static fn(string $path): string => $appUrl . '/index.php?route=' . rawurlencode('/' . ltrim($path, '/'));
$isLoggedIn = is_string(Session::get('user_name')) && Session::get('user_name') !== '';
$userRole = (string) Session::get('user_role', Role::STUDENT);
$userStatus = (string) Session::get('user_status', Role::STATUS_PENDING);
$canTeach = $isLoggedIn && $userStatus === Role::STATUS_ACTIVE && Role::canManageCourses($userRole);

$query = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$category = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';

$filtered = array_values(array_filter($courses, function (array $course) use ($query, $category): bool {
    if ($query !== '') {
        $haystack = strtolower(($course['title'] ?? '') . ' ' . ($course['description'] ?? '') . ' ' . ($course['instructor'] ?? ''));
        if (!str_contains($haystack, strtolower($query))) {
            return false;
        }
    }
    if ($category !== '' && strtolower((string) ($course['instructor'] ?? '')) !== strtolower($category)) {
        return false;
    }
    return true;
}));

$instructors = array_values(array_unique(array_filter(array_map(
    static fn(array $c): string => (string) ($c['instructor'] ?? ''),
    $courses
))));
sort($instructors);
?>
<header class="lms-catalog-header">
    <div>
        <p class="lms-catalog-eyebrow">Catalog</p>
        <h1 class="lms-catalog-title">Explore courses</h1>
        <p class="lms-catalog-copy">Published courses from instructors on the platform.</p>
    </div>
    <?php if ($canTeach): ?>
        <a class="btn btn-primary" href="<?= View::escape($link('/teach')) ?>">
            <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>New course
        </a>
    <?php elseif (!$isLoggedIn): ?>
        <a class="btn btn-outline-primary" href="<?= View::escape($link('/login')) ?>">
            <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Sign in
        </a>
    <?php endif; ?>
</header>

<form class="lms-catalog-toolbar" method="get" action="<?= View::escape($appUrl) ?>/index.php" role="search">
    <input type="hidden" name="route" value="/courses">

    <div class="lms-search">
        <i class="bi bi-search lms-search-icon" aria-hidden="true"></i>
        <input
            class="lms-search-input"
            type="search"
            name="q"
            value="<?= View::escape($query) ?>"
            placeholder="Search by title, description, or instructor"
            maxlength="120"
            aria-label="Search courses">
    </div>

    <div class="lms-filter">
        <label class="lms-sr-only" for="catalog-category">Filter by instructor</label>
        <select class="lms-select" id="catalog-category" name="category">
            <option value="">All instructors</option>
            <?php foreach ($instructors as $instructor): ?>
                <option value="<?= View::escape($instructor) ?>" <?= $category === $instructor ? 'selected' : '' ?>>
                    <?= View::escape($instructor) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <button class="btn btn-outline-secondary" type="submit">
        <i class="bi bi-funnel me-1" aria-hidden="true"></i>Filter
    </button>

    <?php if ($query !== '' || $category !== ''): ?>
        <a class="btn btn-link lms-clear" href="<?= View::escape($link('/courses')) ?>">Clear</a>
    <?php endif; ?>
</form>

<?php if (!empty($courses) && ($query !== '' || $category !== '')): ?>
    <p class="lms-catalog-results" role="status" aria-live="polite">
        <strong><?= count($filtered) ?></strong> of <strong><?= count($courses) ?></strong> courses match your filters.
    </p>
<?php endif; ?>

<?php if (empty($courses)): ?>
    <div class="lms-empty lms-empty-lg">
        <i class="bi bi-journal-x" aria-hidden="true"></i>
        <h2 class="h5 fw-semibold mb-1">No published courses yet</h2>
        <p>When instructors publish a course, it appears here.</p>
        <?php if ($canTeach): ?>
            <a class="btn btn-primary btn-sm" href="<?= View::escape($link('/teach')) ?>">
                <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Create the first course
            </a>
        <?php endif; ?>
    </div>
<?php elseif (empty($filtered)): ?>
    <div class="lms-empty lms-empty-lg">
        <i class="bi bi-search" aria-hidden="true"></i>
        <h2 class="h5 fw-semibold mb-1">No matches</h2>
        <p>Try a different search term or clear the filters.</p>
        <a class="btn btn-outline-secondary btn-sm" href="<?= View::escape($link('/courses')) ?>">Clear filters</a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($filtered as $course): ?>
            <?php
                $cid = (int) ($course['id'] ?? 0);
                $title = (string) ($course['title'] ?? 'Untitled course');
                $description = (string) ($course['description'] ?? '');
                $instructor = (string) ($course['instructor'] ?? 'Unknown instructor');
                $initials = mb_strtoupper(mb_substr($instructor, 0, 1) ?: '?');
            ?>
            <div class="col-12 col-md-6 col-xl-4">
                <article class="lms-course-card">
                    <div class="lms-course-card-top">
                        <span class="lms-course-card-badge">Course</span>
                    </div>
                    <h2 class="lms-course-card-title">
                        <a class="lms-course-card-link" href="<?= View::escape($link('/courses/' . $cid)) ?>">
                            <?= View::escape($title) ?>
                        </a>
                    </h2>
                    <p class="lms-course-card-desc">
                        <?= View::escape(mb_strimwidth($description, 0, 150, '…')) ?>
                    </p>
                    <footer class="lms-course-card-footer">
                        <span class="lms-course-card-instructor">
                            <span class="lms-course-card-avatar" aria-hidden="true"><?= View::escape($initials) ?></span>
                            <?= View::escape($instructor) ?>
                        </span>
                        <span class="lms-course-card-cta" aria-hidden="true">
                            View<i class="bi bi-arrow-right ms-1"></i>
                        </span>
                    </footer>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>