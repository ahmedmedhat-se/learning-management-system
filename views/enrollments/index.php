<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Role;
use App\Core\Session;
use App\Core\View;
use App\Security\Csrf;

$enrollments = $enrollments ?? [];
$link = static fn(string $path): string => App::url($path);
$role = (string) Session::get('user_role', Role::STUDENT);
?>
<header class="lms-admin-header">
    <div>
        <p class="lms-admin-eyebrow">Enrollments</p>
        <h1 class="lms-admin-title">Pending requests</h1>
        <p class="lms-admin-copy">
            <?php if ($role === Role::ADMIN): ?>
                All pending enrollment requests across the platform.
            <?php else: ?>
                Students requesting to enroll in your courses.
            <?php endif; ?>
        </p>
    </div>
</header>

<div class="lms-panel">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">Student</th>
                    <th scope="col">Course</th>
                    <th scope="col">Requested</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($enrollments)): ?>
                    <tr>
                        <td colspan="4" class="text-center text-body-secondary py-4">
                            No pending enrollment requests.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($enrollments as $e): ?>
                        <?php $eid = (int) ($e['id'] ?? 0); ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= View::escape($e['student_name'] ?? '') ?></div>
                                <div class="small text-body-secondary"><?= View::escape($e['student_email'] ?? '') ?></div>
                            </td>
                            <td><?= View::escape($e['course_title'] ?? '') ?></td>
                            <td class="small text-body-secondary"><?= View::escape($e['created_at'] ?? '') ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <form method="post"
                                          action="<?= View::escape($link('/enrollments/' . $eid . '/approve')) ?>"
                                          class="d-inline">
                                        <?= Csrf::field() ?>
                                        <button class="btn btn-sm btn-outline-success" type="submit">
                                            <i class="bi bi-check2"></i>Approve
                                        </button>
                                    </form>
                                    <form method="post"
                                          action="<?= View::escape($link('/enrollments/' . $eid . '/reject')) ?>"
                                          class="d-inline">
                                        <?= Csrf::field() ?>
                                        <button class="btn btn-sm btn-outline-danger" type="submit">
                                            <i class="bi bi-x"></i>Reject
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>