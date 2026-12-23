<?php
use App\Core\View;
use App\Support\Flash;

$flash = Flash::get();
if (is_array($flash) && !empty($flash['message'])):
    $type = in_array($flash['type'] ?? '', ['success', 'danger', 'warning', 'info'], true)
        ? $flash['type']
        : 'info';
?>
<div class="alert alert-<?= View::escape($type) ?> alert-dismissible fade show shadow-sm" role="alert">
    <?= View::escape($flash['message']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>