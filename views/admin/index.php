<?php
use App\Core\App;
use App\Core\View;

$users = $users ?? [];
$courses = $courses ?? [];
$appUrl = App::config('app.url', '');
$link = fn(string $path) => $appUrl . '/index.php?route=' . $path;
?>
<h1 class="h2 fw-semibold mb-4">Administration</h1>

<div class="row g-4">
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-body border-0 pt-4">
                <h2 class="h5 fw-semibold mb-0">Users</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Name</th>
                            <th scope="col">Email</th>
                            <th scope="col">Role</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="4" class="text-center text-body-secondary py-4">No users found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?= (int) ($user['id'] ?? 0) ?></td>
                                    <td><?= View::escape($user['name'] ?? '') ?></td>
                                    <td><?= View::escape($user['email'] ?? '') ?></td>
                                    <td><span class="badge text-bg-secondary"><?= View::escape($user['role'] ?? '') ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-body border-0 pt-4">
                <h2 class="h5 fw-semibold mb-0">Courses</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Title</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($courses)): ?>
                            <tr><td colspan="3" class="text-center text-body-secondary py-4">No courses found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($courses as $course): ?>
                                <tr>
                                    <td><?= (int) ($course['id'] ?? 0) ?></td>
                                    <td><?= View::escape($course['title'] ?? '') ?></td>
                                    <td>
                                        <span class="badge text-bg-<?= (int) ($course['published'] ?? 0) === 1 ? 'success' : 'secondary' ?>">
                                            <?= (int) ($course['published'] ?? 0) === 1 ? 'Published' : 'Draft' ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>