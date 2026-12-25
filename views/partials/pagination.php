<?php
declare(strict_types=1);

use App\Core\View;

$pager = $pager ?? null;
$baseParams = $baseParams ?? [];
$link = $link ?? static fn(string $path): string => \App\Core\App::url($path);
$route = $route ?? '/admin';
$pageParam = $pageParam ?? 'page';

if (!$pager || $pager->totalPages <= 1) {
    return;
}

$buildUrl = static function (int $page) use ($route, $baseParams, $link, $pageParam): string {
    $params = $baseParams;
    $params[$pageParam] = $page;
    return $link($route . '?' . http_build_query($params));
};
?>
<nav class="lms-pagination" aria-label="Pagination">
    <?php if ($pager->hasPrev()): ?>
        <a class="lms-pagination-btn" href="<?= View::escape($buildUrl($pager->page - 1)) ?>" aria-label="Previous page">
            <i class="bi bi-chevron-left"></i>
        </a>
    <?php else: ?>
        <span class="lms-pagination-btn disabled" aria-hidden="true"><i class="bi bi-chevron-left"></i></span>
    <?php endif; ?>

    <?php foreach ($pager->pages() as $p): ?>
        <a class="lms-pagination-btn<?= $p === $pager->page ? ' active' : '' ?>"
           href="<?= View::escape($buildUrl($p)) ?>"
           <?= $p === $pager->page ? 'aria-current="page"' : '' ?>>
            <?= $p ?>
        </a>
    <?php endforeach; ?>

    <?php if ($pager->hasNext()): ?>
        <a class="lms-pagination-btn" href="<?= View::escape($buildUrl($pager->page + 1)) ?>" aria-label="Next page">
            <i class="bi bi-chevron-right"></i>
        </a>
    <?php else: ?>
        <span class="lms-pagination-btn disabled" aria-hidden="true"><i class="bi bi-chevron-right"></i></span>
    <?php endif; ?>

    <span class="lms-pagination-meta">
        <?= $pager->rangeStart() ?>–<?= $pager->rangeEnd() ?> of <?= $pager->total ?>
    </span>
</nav>