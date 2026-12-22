<?php
declare(strict_types=1);
use Lumina\{Auth, Courses, Csrf, HttpError, Quizzes, Authoring, Admin};
require dirname(__DIR__) . '/src/autoload.php';
ini_set('display_errors', '0'); ini_set('log_errors', '1'); ini_set('error_log', dirname(__DIR__) . '/storage/logs/app.log');
header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY'); header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
ini_set('session.use_strict_mode', '1'); ini_set('session.use_only_cookies', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$url = fn(string $p) => $base . $p;
$me = null;
function view(string $name, array $data = []): void {
    global $url, $me; extract($data);
    ob_start(); require dirname(__DIR__) . "/views/$name.php"; $body = ob_get_clean();
    require dirname(__DIR__) . '/views/layout.php';
}
function go(string $p): never { global $url; header('Location: ' . $url($p), true, 303); exit; }
function post(string $k): string { return is_string($_POST[$k] ?? null) ? $_POST[$k] : ''; }
try {
    $c = require dirname(__DIR__) . '/config/local.php';
    $db = new PDO($c['dsn'], $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $auth = new Auth($db); $courses = new Courses($db); $quizzes = new Quizzes($db); $me = $auth->user();
    $path = substr(rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), strlen($base)) ?: '/';
    $method = $_SERVER['REQUEST_METHOD']; $is = $method === 'POST';
    if ($is && !Csrf::check($_POST['_csrf'] ?? null)) throw new HttpError('Your form expired. Reload the page and try again.', 419);
    $need = function () use (&$me): int { if (!$me) go('/login'); return (int)$me['id']; };
    $slug = '([a-z0-9-]+)';
    if (!$is && ($path === '/' || $path === '/courses')) {
        $q = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
        view('catalog', ['list' => $courses->catalog($q), 'q' => $q]);
    } elseif ($path === '/login' || $path === '/register') {
        $error = ''; $reg = $path === '/register';
        if ($is) try {
            if ($reg) $auth->register(post('name'), post('email'), post('password'));
            if ($auth->login(post('email'), post('password'), $_SERVER['REMOTE_ADDR'])) go('/dashboard');
            $error = 'Sign-in failed. Check your details, or wait 30 minutes after repeated attempts.';
        } catch (InvalidArgumentException $x) { $error = $x->getMessage(); }
        view('auth', compact('reg', 'error'));
    } elseif ($is && $path === '/logout') { $auth->logout(); go('/'); }
    elseif (!$is && $path === '/dashboard') view('dashboard', ['list' => $courses->mine($need())]);
    elseif (!$is && preg_match("#^/courses/$slug$#", $path, $m)) {
        $course = $courses->find($m[1]);
        view('course', ['course' => $course, 'lessons' => $courses->lessons((int)$course['id']), 'enrolled' => $me && $courses->enrollment((int)$me['id'], (int)$course['id'])]);
    } elseif ($is && preg_match("#^/courses/$slug/enroll$#", $path, $m)) {
        $uid = $need(); $courses->enroll($uid, (int)$courses->find($m[1])['id']); go("/courses/$m[1]/learn");
    } elseif (preg_match("#^/courses/$slug/learn(?:/(\d+))?$#", $path, $m)) {
        $uid = $need(); $course = $courses->find($m[1]); $cid = (int)$course['id'];
        $all = $courses->lessons($cid, $uid);
        $id = (int)($m[2] ?? $all[0]['id'] ?? 0);
        if ($is) { $courses->complete($uid, $cid, $id); go("/courses/$m[1]/learn/$id"); }
        view('learn', ['quiz' => $quizzes->forLesson($id), 'course' => $course, 'lesson' => $courses->lesson($uid, $cid, $id), 'lessons' => $all]);
    } elseif (preg_match("#^/courses/$slug/quiz/(\d+)$#", $path, $m)) {
        $uid = $need(); $course = $courses->find($m[1]);
        if (!$courses->enrollment($uid, (int)$course['id'])) throw new HttpError('Enroll to take this quiz.', 403);
        $quiz = $quizzes->inCourse((int)$m[2], (int)$course['id']);
        if ($is && post('start')) { $quizzes->start($uid, $quiz); go($path); }
        if ($is) go('/quiz-attempts/' . $quizzes->submit($uid, $quiz, is_array($_POST['a'] ?? null) ? $_POST['a'] : []) . '/result');
        $attempt = $quizzes->active($uid, $quiz);
        view('quiz', ['quiz' => $quiz, 'attempt' => $attempt, 'used' => $quizzes->used($uid, (int)$quiz['id']), 'questions' => $quizzes->questions((int)$quiz['id'])]);
    } elseif (!$is && preg_match("#^/quiz-attempts/(\d+)/result$#", $path, $m)) {
        view('result', ['r' => $quizzes->result($need(), (int)$m[1])]);
    } elseif (preg_match("#^/instructor/courses(?:/(\d+)(/publish)?)?$#", $path, $m)) {
        $need(); $author = new Authoring($db, $me); $id = (int)($m[1] ?? 0);
        if ($is) {
            if (isset($m[2])) $author->toggle($id);
            elseif ($id) $author->addLesson($id, post('title'), post('body'));
            else $id = $author->create(post('title'), post('body'));
            go("/instructor/courses/$id");
        }
        view('teach', ['course' => $id ? $author->owned($id) : null, 'lessons' => $id ? $courses->lessons($id) : [], 'list' => $author->courses()]);
    } elseif (preg_match("#^/instructor/courses/(\d+)/lessons/(\d+)(/delete|/question)?$#", $path, $m)) {
        $need(); $author = new Authoring($db, $me); [$cid, $lid] = [(int)$m[1], (int)$m[2]]; $act = $m[3] ?? '';
        if ($is) {
            if ($act === '/delete') { $author->deleteLesson($cid, $lid); go("/instructor/courses/$cid"); }
            if ($act === '/question') $author->addQuestion($cid, $lid, post('text'), is_array($_POST['o'] ?? null) ? $_POST['o'] : [], (int)post('correct'));
            else $author->save($cid, $lid, post('title'), post('body'));
            go("/instructor/courses/$cid/lessons/$lid");
        }
        $quiz = $quizzes->forLesson($lid);
        view('lesson', ['lesson' => $author->lesson($cid, $lid), 'cid' => $cid, 'questions' => $quiz ? $quizzes->questions((int)$quiz['id']) : []]);
    } elseif (preg_match("#^/admin(?:/(users|courses)(?:/(\d+))?(?:/(delete|reset-password|status))?)?$#", $path, $m)) {
        $need(); $admin = new Admin($db, $me);
        if ($is) {
            $kind = $m[1] ?? ''; $id = (int)($m[2] ?? 0); $act = $m[3] ?? '';
            if ($kind === 'courses' && $act === 'status') $admin->status($id, post('status'));
            elseif ($kind === 'users' && !$id) $_SESSION['flash'] = 'Temporary password: ' . $admin->create(post('name'), post('email'), post('role'));
            elseif ($act === 'reset-password') $_SESSION['flash'] = 'Temporary password: ' . $admin->reset($id);
            elseif ($act === 'delete') $admin->delete($id);
            elseif ($kind === 'users') $admin->update($id, post('role'), post('active') === '1');
            go('/admin');
        }
        $flash = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
        $q = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
        view('admin', ['users' => $admin->users($q), 'list' => $admin->courses(), 'flash' => $flash, 'q' => $q]);
    } else throw new HttpError('Page not found.', 404);
} catch (Throwable $x) {
    $code = $x instanceof HttpError ? $x->getCode() : 500;
    if ($code === 500) error_log((string)$x);
    http_response_code($code);
    view('error', ['code' => $code, 'message' => $code === 500 ? 'Something went wrong. Check that the installer has run, then try again.' : $x->getMessage()]);
}
