<?php

declare(strict_types=1);

use App\Core\App;
use App\Core\Request;
use App\Core\Router;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CourseController;
use App\Controllers\DashboardController;
use App\Controllers\LessonController;
use App\Controllers\ProfileController;
use App\Controllers\QuizController;
use App\Controllers\TeachController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;

require dirname(__DIR__) . '/src/Core/App.php';

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

App::boot(dirname(__DIR__), [
    'app' => require dirname(__DIR__) . '/config/app.php',
    'database' => require dirname(__DIR__) . '/config/database.php',
    'security' => require dirname(__DIR__) . '/config/security.php',
]);

$router = new Router();

$router->get('/', [CourseController::class, 'catalog']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/pending', [AuthController::class, 'pending']);
$router->post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class]);

$router->get('/dashboard', [DashboardController::class, 'index'], [AuthMiddleware::class]);

$router->get('/courses', [CourseController::class, 'catalog']);
$router->get('/courses/{id}', [CourseController::class, 'show']);
$router->post('/courses/{id}/enroll', [CourseController::class, 'enroll'], [AuthMiddleware::class, CsrfMiddleware::class]);

$router->get('/lessons/{id}', [LessonController::class, 'show'], [AuthMiddleware::class]);

$router->get('/quizzes/{id}', [QuizController::class, 'show'], [AuthMiddleware::class]);
$router->post('/quizzes/{id}/submit', [QuizController::class, 'submit'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/quizzes/{id}/result/{attemptId}', [QuizController::class, 'result'], [AuthMiddleware::class]);

$router->get('/teach', [TeachController::class, 'index'], [AuthMiddleware::class]);
$router->post('/teach/courses', [TeachController::class, 'storeCourse'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/teach/courses/{id}/publish', [TeachController::class, 'publish'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/teach/lessons', [TeachController::class, 'storeLesson'], [AuthMiddleware::class, CsrfMiddleware::class]);

$router->post('/teach/courses/{id}/unpublish', [TeachController::class, 'unpublish'], [AuthMiddleware::class, CsrfMiddleware::class]);

$router->post('/admin/courses/{id}/approve', [AdminController::class, 'approveCourse'], [
    [RoleMiddleware::class, ['admin']],
    CsrfMiddleware::class,
]);
$router->post('/admin/courses/{id}/reject', [AdminController::class, 'rejectCourse'], [
    [RoleMiddleware::class, ['admin']],
    CsrfMiddleware::class,
]);

$router->get('/profile', [ProfileController::class, 'edit'], [AuthMiddleware::class]);
$router->post('/profile', [ProfileController::class, 'update'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/profile/avatar/remove', [ProfileController::class, 'removeAvatar'], [AuthMiddleware::class, CsrfMiddleware::class]);

$router->get('/admin', [AdminController::class, 'index'], [
    [RoleMiddleware::class, ['admin']],
]);
$router->post('/admin/users/{id}/approve', [AdminController::class, 'approve'], [
    [RoleMiddleware::class, ['admin']],
    CsrfMiddleware::class,
]);
$router->post('/admin/users/{id}/role', [AdminController::class, 'changeRole'], [
    [RoleMiddleware::class, ['admin']],
    CsrfMiddleware::class,
]);
$router->post('/admin/users/{id}/status', [AdminController::class, 'setStatus'], [
    [RoleMiddleware::class, ['admin']],
    CsrfMiddleware::class,
]);

$router->post('/admin/users/{id}/name/approve', [AdminController::class, 'approveName'], [
    [RoleMiddleware::class, ['admin']],
    CsrfMiddleware::class,
]);
$router->post('/admin/users/{id}/name/reject', [AdminController::class, 'rejectName'], [
    [RoleMiddleware::class, ['admin']],
    CsrfMiddleware::class,
]);

$router->dispatch(new Request());
