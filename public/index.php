<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Request;
use App\Core\Router;
use App\Controllers\AdminController;
use App\Controllers\AssistantController;
use App\Controllers\AuthController;
use App\Controllers\CourseController;
use App\Controllers\DashboardController;
use App\Controllers\EnrollmentController;
use App\Controllers\LessonController;
use App\Controllers\ProfileController;
use App\Controllers\QuizAuthoringController;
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

/* Public */
$router->get('/', [CourseController::class, 'catalog']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login'], [CsrfMiddleware::class]);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register'], [CsrfMiddleware::class]);
$router->get('/pending', [AuthController::class, 'pending']);
$router->post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class, CsrfMiddleware::class]);

/* Dashboard */
$router->get('/dashboard', [DashboardController::class, 'index'], [AuthMiddleware::class]);

/* Catalog & enrollment */
$router->get('/courses', [CourseController::class, 'catalog']);
$router->get('/courses/{id}', [CourseController::class, 'show']);
$router->post('/courses/{id}/enroll', [EnrollmentController::class, 'request'], [AuthMiddleware::class, CsrfMiddleware::class]);

$router->get('/enrollments', [EnrollmentController::class, 'pending'], [AuthMiddleware::class]);
$router->post('/enrollments/{id}/approve', [EnrollmentController::class, 'approve'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/enrollments/{id}/reject', [EnrollmentController::class, 'reject'], [AuthMiddleware::class, CsrfMiddleware::class]);

/* Lessons & quizzes */
$router->get('/lessons/{id}', [LessonController::class, 'show'], [AuthMiddleware::class]);

$router->get('/quizzes/{id}', [QuizController::class, 'show'], [AuthMiddleware::class]);
$router->post('/quizzes/{id}/submit', [QuizController::class, 'submit'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/quizzes/{id}/result/{attemptId}', [QuizController::class, 'result'], [AuthMiddleware::class]);

/* Instructor studio */
$router->get('/teach', [TeachController::class, 'index'], [AuthMiddleware::class]);
$router->post('/teach/courses', [TeachController::class, 'storeCourse'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/teach/courses/{id}/publish', [TeachController::class, 'publish'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/teach/courses/{id}/unpublish', [TeachController::class, 'unpublish'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/teach/lessons', [TeachController::class, 'storeLesson'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/teach/courses/{courseId}/assistants', [TeachController::class, 'assignAssistant'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/teach/courses/{courseId}/assistants/{assistantId}/remove', [TeachController::class, 'removeAssistant'], [AuthMiddleware::class, CsrfMiddleware::class]);

/* Assistant studio */
$router->get('/assistant', [AssistantController::class, 'index'], [AuthMiddleware::class]);
$router->post('/assistant/upload', [AssistantController::class, 'upload'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/assistant/materials/{id}/edit', [AssistantController::class, 'edit'], [AuthMiddleware::class]);
$router->post('/assistant/materials/{id}', [AssistantController::class, 'update'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/assistant/materials/{id}/delete', [AssistantController::class, 'delete'], [AuthMiddleware::class, CsrfMiddleware::class]);

/* Profile */
$router->get('/profile', [ProfileController::class, 'edit'], [AuthMiddleware::class]);
$router->post('/profile', [ProfileController::class, 'update'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/profile/avatar/remove', [ProfileController::class, 'removeAvatar'], [AuthMiddleware::class, CsrfMiddleware::class]);

/* Admin */
$router->get('/admin', [AdminController::class, 'index'], [[RoleMiddleware::class, ['admin']]]);
$router->post('/admin/users/{id}/approve', [AdminController::class, 'approve'], [[RoleMiddleware::class, ['admin']], CsrfMiddleware::class]);
$router->post('/admin/users/{id}/role', [AdminController::class, 'changeRole'], [[RoleMiddleware::class, ['admin']], CsrfMiddleware::class]);
$router->post('/admin/users/{id}/status', [AdminController::class, 'setStatus'], [[RoleMiddleware::class, ['admin']], CsrfMiddleware::class]);
$router->post('/admin/users/{id}/name/approve', [AdminController::class, 'approveName'], [[RoleMiddleware::class, ['admin']], CsrfMiddleware::class]);
$router->post('/admin/users/{id}/name/reject', [AdminController::class, 'rejectName'], [[RoleMiddleware::class, ['admin']], CsrfMiddleware::class]);
$router->post('/admin/courses/{id}/approve', [AdminController::class, 'approveCourse'], [[RoleMiddleware::class, ['admin']], CsrfMiddleware::class]);
$router->post('/admin/courses/{id}/reject', [AdminController::class, 'rejectCourse'], [[RoleMiddleware::class, ['admin']], CsrfMiddleware::class]);

$router->get('/admin/assistants', [AdminController::class, 'assistants'], [[RoleMiddleware::class, ['admin']]]);
$router->post('/admin/assistants', [AdminController::class, 'assignAssistant'], [[RoleMiddleware::class, ['admin']], CsrfMiddleware::class]);
$router->post('/admin/assistants/{courseId}/{assistantId}/remove', [AdminController::class, 'removeAssistant'], [[RoleMiddleware::class, ['admin']], CsrfMiddleware::class]);

$router->post('/admin/users/{id}/unlock', [AdminController::class, 'unlockUser'], [[RoleMiddleware::class, ['admin']], CsrfMiddleware::class]);
$router->get('/admin/audit', [AdminController::class, 'auditLog'], [[RoleMiddleware::class, ['admin']]]);

/* Admin — approvals queue */
$router->get('/admin/approvals', [AdminController::class, 'approvals'], [[RoleMiddleware::class, ['admin']]]);
$router->post('/admin/approvals/{id}/approve', [AdminController::class, 'approveRequest'], [[RoleMiddleware::class, ['admin']], CsrfMiddleware::class]);
$router->post('/admin/approvals/{id}/reject', [AdminController::class, 'rejectRequest'], [[RoleMiddleware::class, ['admin']], CsrfMiddleware::class]);

/* Instructor studio — course editing */
$router->get('/teach/courses/{id}/edit', [TeachController::class, 'editCourse'], [AuthMiddleware::class]);
$router->post('/teach/courses/{id}', [TeachController::class, 'updateCourse'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/teach/courses/{id}/delete', [TeachController::class, 'deleteCourse'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/teach/courses/{id}/lessons', [TeachController::class, 'lessons'], [AuthMiddleware::class]);

/* Quiz authoring */
$router->get('/teach/quizzes', [QuizAuthoringController::class, 'index'], [AuthMiddleware::class]);
$router->post('/teach/quizzes', [QuizAuthoringController::class, 'storeQuiz'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/teach/quizzes/{id}', [QuizAuthoringController::class, 'show'], [AuthMiddleware::class]);
$router->post('/teach/quizzes/{id}/questions', [QuizAuthoringController::class, 'addQuestion'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/teach/quizzes/{id}/delete', [QuizAuthoringController::class, 'deleteQuiz'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/teach/quizzes/{quizId}/questions/{questionId}/delete', [QuizAuthoringController::class, 'deleteQuestion'], [AuthMiddleware::class, CsrfMiddleware::class]);

/* Email Verification */
$router->get('/verify-notice', [AuthController::class, 'verifyNotice']);
$router->get('/verify-email', [AuthController::class, 'verifyEmail']);
$router->post('/verify-email/resend', [AuthController::class, 'resendVerification'], [AuthMiddleware::class, CsrfMiddleware::class]);

/* Materials */
$router->get('/materials/{materialId}/download', [CourseController::class, 'downloadMaterial'], [AuthMiddleware::class]);

$router->dispatch(new Request());