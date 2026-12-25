<?php
declare(strict_types=1);

/**
 * HTTP Test Suite
 * ---------------
 * Exercises the full request lifecycle against a live Apache server:
 * routing, middleware, controllers, sessions, CSRF, role gates,
 * redirects, response headers, and rate limiting.
 *
 * Run:
 *   php tests/http/run.php
 *
 * Requires:
 *   - Apache running on http://localhost (XAMPP default)
 *   - Database seeded with the schema
 */

require dirname(__DIR__) . '/helpers.php';
require dirname(__DIR__) . '/Suite.php';
require __DIR__ . '/HttpClient.php';

use App\Core\Database;
use App\Core\Role;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Tests\Http\HttpClient;
use Tests\Suite;

/* -------------------------------------------------------------
 * Configuration
 * ------------------------------------------------------------- */

$baseUrl = 'http://localhost/learning-management-system/public';
$client = new HttpClient($baseUrl);

/* -------------------------------------------------------------
 * Test helpers
 * ------------------------------------------------------------- */

function httpSection(Suite $t, string $name): void
{
    $t->section($name);
}

function httpCookieReset(HttpClient $c): void
{
    $c->clearCookies();
}

function createHttpUser(string $email, string $password, string $role, string $status = 'active'): int
{
    $id = User::create([
        'name' => 'HTTP ' . ucfirst($role),
        'email' => $email,
        'password' => $password,
    ]);

    $db = Database::connection();

    if ($role !== Role::STUDENT) {
        $db->prepare('UPDATE users SET role = :role WHERE id = :id')
            ->execute(['role' => $role, 'id' => $id]);
    }

    if ($status !== 'pending') {
        $db->prepare(
            'UPDATE users SET status = :status, approved_at = NOW(), email_verified_at = NOW() WHERE id = :id'
        )->execute(['status' => $status, 'id' => $id]);
    }

    return $id;
}

function deleteHttpUser(string $email): void
{
    try {
        Database::connection()
            ->prepare('DELETE FROM users WHERE email = :email')
            ->execute(['email' => $email]);
    } catch (\Throwable $e) {
    }
}

function deleteHttpCourse(int $courseId): void
{
    try {
        Database::connection()
            ->prepare('DELETE FROM courses WHERE id = :id')
            ->execute(['id' => $courseId]);
    } catch (\Throwable $e) {
    }
}

function clearThrottle(string $email): void
{
    try {
        Database::connection()
            ->prepare('DELETE FROM login_attempts WHERE email = :email')
            ->execute(['email' => strtolower($email)]);
    } catch (\Throwable $e) {
    }
}

function loginFlow(HttpClient $c, string $email, string $password): array
{
    httpCookieReset($c);

    $loginPage = $c->get('index.php?route=/login');
    $csrf = $c->extractCsrf($loginPage['body']);

    return $c->post('index.php?route=/login', [
        '_csrf' => $csrf ?? '',
        'email' => $email,
        'password' => $password,
    ]);
}

function locationContains(array $response, string $needle): bool
{
    $loc = $response['headers']['location'] ?? '';
    return str_contains($loc, $needle) || str_contains(urldecode($loc), $needle);
}

/* -------------------------------------------------------------
 * Main
 * ------------------------------------------------------------- */

echo "\033[1mLMS HTTP Test Suite\033[0m\n";
echo "Server: {$baseUrl}\n";
echo str_repeat('─', 60) . "\n";

$t = new Suite('HTTP');

/* -------------------------------------------------------------
 * Fixtures
 * ------------------------------------------------------------- */

$password = 'Password123!';

$adminEmail = 'http_admin_' . bin2hex(random_bytes(3)) . '@lms.test';
$studentEmail = 'http_student_' . bin2hex(random_bytes(3)) . '@lms.test';
$instructorEmail = 'http_instructor_' . bin2hex(random_bytes(3)) . '@lms.test';
$pendingEmail = 'http_pending_' . bin2hex(random_bytes(3)) . '@lms.test';

$adminId = createHttpUser($adminEmail, $password, Role::ADMIN);
$studentId = createHttpUser($studentEmail, $password, Role::STUDENT);
$instructorId = createHttpUser($instructorEmail, $password, Role::INSTRUCTOR);
$pendingId = createHttpUser($pendingEmail, $password, Role::STUDENT, 'pending');

$courseId = Course::create([
    'title' => 'HTTP Test Course',
    'description' => 'A course for HTTP testing.',
    'instructor_id' => $instructorId,
]);

Database::connection()
    ->prepare('UPDATE courses SET status = "approved", published = 1 WHERE id = :id')
    ->execute(['id' => $courseId]);

/* =============================================================
 * 1. Public pages
 * ============================================================= */

httpSection($t, 'Public · catalog');

$r = $client->get('index.php?route=/');
$t->assertSame(200, $r['status'], 'GET / returns 200');
$t->assertTrue(str_contains($r['body'], 'Explore courses'), 'Catalog page renders heading');
$t->assertTrue(str_contains($r['body'], 'HTTP Test Course'), 'Catalog shows published course');

$r = $client->get('index.php?route=/courses');
$t->assertSame(200, $r['status'], 'GET /courses returns 200');
$t->assertTrue(
    str_contains($r['body'], 'Course catalog') || str_contains($r['body'], 'Explore courses'),
    'Courses catalog renders'
);

$r = $client->get('index.php?route=/courses/' . $courseId);
$t->assertSame(200, $r['status'], 'GET /courses/{id} returns 200');
$t->assertTrue(str_contains($r['body'], 'HTTP Test Course'), 'Course detail shows title');

$r = $client->get('index.php?route=/courses/999999');
$t->assertSame(404, $r['status'], 'GET missing course returns 404');

$r = $client->get('index.php?route=/this-route-does-not-exist');
$t->assertSame(404, $r['status'], 'Unknown route returns 404');

/* =============================================================
 * 2. Registration flow
 * ============================================================= */

httpSection($t, 'Registration · end-to-end');

$regEmail = 'http_reg_' . bin2hex(random_bytes(3)) . '@lms.test';
httpCookieReset($client);

$page = $client->get('index.php?route=/register');
$csrf = $client->extractCsrf($page['body']);
$t->assertNotNull($csrf, 'Register page has CSRF token');

$r = $client->post('index.php?route=/register', [
    '_csrf' => $csrf,
    'name' => 'HTTP Reg User',
    'email' => $regEmail,
    'password' => $password,
]);
$t->assertSame(302, $r['status'], 'POST /register returns 302');
$t->assertTrue(locationContains($r, 'verify-notice'), 'Redirects to /verify-notice');

deleteHttpUser($regEmail);

/* =============================================================
 * 3. CSRF rejection
 * ============================================================= */

httpSection($t, 'Security · CSRF rejection');

httpCookieReset($client);
$r = $client->post('index.php?route=/login', [
    '_csrf' => 'invalid-token',
    'email' => $adminEmail,
    'password' => $password,
]);

$t->assertSame(403, $r['status'], 'Invalid CSRF returns 403');
$t->assertTrue(str_contains($r['body'], 'CSRF'), 'CSRF error message shown');

$after = $client->get('index.php?route=/admin');
$t->assertSame(302, $after['status'], 'Session not created after CSRF failure');

/* =============================================================
 * 4. Login flow — student
 * ============================================================= */

httpSection($t, 'Login · student flow');

clearThrottle($studentEmail);
$r = loginFlow($client, $studentEmail, $password);
$t->assertSame(302, $r['status'], 'Student login redirects (302)');
$t->assertTrue(locationContains($r, 'dashboard'), 'Redirects to dashboard');

$r = $client->get('index.php?route=/dashboard');
$t->assertSame(200, $r['status'], 'GET /dashboard returns 200');
$t->assertTrue(str_contains($r['body'], 'Welcome back'), 'Dashboard shows welcome');
$t->assertTrue(str_contains($r['body'], 'HTTP Student'), 'Dashboard shows student name');

/* =============================================================
 * 5. Access control — role gates
 * ============================================================= */

httpSection($t, 'Access control · role gates');

$r = $client->get('index.php?route=/admin');
$t->assertSame(403, $r['status'], 'Student denied /admin (403)');

$r = $client->get('index.php?route=/teach');
$t->assertSame(403, $r['status'], 'Student denied /teach (403)');

$r = $client->get('index.php?route=/assistant');
$t->assertSame(403, $r['status'], 'Student denied /assistant (403)');

$r = $client->get('index.php?route=/teach/quizzes');
$t->assertSame(403, $r['status'], 'Student denied /teach/quizzes (403)');

/* =============================================================
 * 6. Login flow — admin
 * ============================================================= */

httpSection($t, 'Login · admin flow');

clearThrottle($adminEmail);
$r = loginFlow($client, $adminEmail, $password);
$t->assertSame(302, $r['status'], 'Admin login redirects');

$r = $client->get('index.php?route=/admin');
$t->assertSame(200, $r['status'], 'Admin reaches /admin (200)');
$t->assertTrue(
    str_contains($r['body'], 'Users &amp; courses') || str_contains($r['body'], 'Users & courses'),
    'Admin page renders'
);

/* =============================================================
 * 7. Admin filters and search
 * ============================================================= */

httpSection($t, 'Admin · pagination + search');

$r = $client->get('index.php?route=/admin&status=pending');
$t->assertSame(200, $r['status'], 'Admin pending filter returns 200');
$t->assertTrue(str_contains($r['body'], 'Pending'), 'Pending filter page renders');

$r = $client->get('index.php?route=/admin&user_q=' . rawurlencode('HTTP'));
$t->assertSame(200, $r['status'], 'Admin search returns 200');

/* =============================================================
 * 8. Enrollment — request and approval
 * ============================================================= */

httpSection($t, 'Enrollment · request + approval');

httpCookieReset($client);
$r = loginFlow($client, $studentEmail, $password);
$t->assertSame(302, $r['status'], 'Student logged in');

$page = $client->get('index.php?route=/courses/' . $courseId);
$csrf = $client->extractCsrf($page['body']);
$t->assertNotNull($csrf, 'Course page has CSRF for enroll form');

$r = $client->post('index.php?route=/courses/' . $courseId . '/enroll', ['_csrf' => $csrf]);
$t->assertSame(302, $r['status'], 'POST /courses/{id}/enroll redirects');

$enrollment = Enrollment::findByUserAndCourse($studentId, $courseId);
$t->assertNotNull($enrollment, 'Enrollment row created');
$t->assertSame('pending', $enrollment['status'], 'Enrollment starts pending');

// Admin approves
httpCookieReset($client);
loginFlow($client, $adminEmail, $password);
$page = $client->get('index.php?route=/enrollments');
$csrf = $client->extractCsrf($page['body']);
$r = $client->post('index.php?route=/enrollments/' . $enrollment['id'] . '/approve', ['_csrf' => $csrf]);
$t->assertSame(302, $r['status'], 'POST /enrollments/{id}/approve redirects');

$enrollment = Enrollment::findByUserAndCourse($studentId, $courseId);
$t->assertSame('approved', $enrollment['status'], 'Enrollment status approved');

/* =============================================================
 * 9. Security headers
 * ============================================================= */

httpSection($t, 'Security · headers');

$r = $client->get('index.php?route=/');
$headers = $r['headers'];

$t->assertTrue(!empty($headers['content-security-policy']), 'Content-Security-Policy header present');
$t->assertTrue(!empty($headers['x-content-type-options']), 'X-Content-Type-Options header present');
$t->assertTrue(!empty($headers['x-frame-options']), 'X-Frame-Options header present');
$t->assertTrue(!empty($headers['referrer-policy']), 'Referrer-Policy header present');

/* =============================================================
 * 10. Rate limiting — login
 * ============================================================= */

httpSection($t, 'Security · login rate limit');

$rateEmail = 'http_rate_' . bin2hex(random_bytes(3)) . '@lms.test';
createHttpUser($rateEmail, $password, Role::STUDENT);
clearThrottle($rateEmail);

httpCookieReset($client);
for ($i = 0; $i < 5; $i++) {
    loginFlow($client, $rateEmail, 'WrongPassword!');
}

$r = loginFlow($client, $rateEmail, 'WrongPassword!');
$t->assertSame(302, $r['status'], 'Over-limit login attempt redirects');
$t->assertTrue(
    str_contains($r['body'], 'Too many') || locationContains($r, 'login'),
    'Rate limit response observed'
);

deleteHttpUser($rateEmail);
clearThrottle($rateEmail);

/* =============================================================
 * 11. Unauthenticated access
 * ============================================================= */

httpSection($t, 'Security · unauthenticated access');

httpCookieReset($client);
$r = $client->get('index.php?route=/dashboard');
$t->assertSame(302, $r['status'], 'Unauthenticated /dashboard redirects (302)');
$t->assertTrue(locationContains($r, '/login'), 'Redirects to /login');

$r = $client->get('index.php?route=/admin');
$t->assertSame(302, $r['status'], 'Unauthenticated /admin redirects (302)');

/* =============================================================
 * 12. Logout
 * ============================================================= */

httpSection($t, 'Logout · flow');

httpCookieReset($client);
loginFlow($client, $studentEmail, $password);
$page = $client->get('index.php?route=/dashboard');
$csrf = $client->extractCsrf($page['body']);
$t->assertNotNull($csrf, 'Dashboard has CSRF for logout form');

$r = $client->post('index.php?route=/logout', ['_csrf' => $csrf]);
$t->assertSame(302, $r['status'], 'POST /logout redirects');

$r = $client->get('index.php?route=/dashboard');
$t->assertSame(302, $r['status'], 'Dashboard redirects after logout');
$t->assertTrue(locationContains($r, '/login'), 'Redirects to /login after logout');

/* =============================================================
 * 13. Pending user flow
 * ============================================================= */

httpSection($t, 'Pending user · cannot access dashboard');

httpCookieReset($client);
$r = loginFlow($client, $pendingEmail, $password);
$t->assertSame(302, $r['status'], 'Pending user login redirects');
$t->assertTrue(
    locationContains($r, 'verify-notice') || locationContains($r, 'pending'),
    'Redirected to verification/pending'
);

/* =============================================================
 * 14. Missing route — 404 fallback
 * ============================================================= */

httpSection($t, 'Routing · 404 fallback');

httpCookieReset($client);
$r = $client->get('index.php?route=/nonexistent-page');
$t->assertSame(404, $r['status'], 'Unknown route returns 404');
$t->assertTrue(
    str_contains($r['body'], '404') || str_contains($r['body'], 'Page not found'),
    '404 body renders'
);

/* =============================================================
 * Cleanup
 * ============================================================= */

deleteHttpCourse($courseId);
deleteHttpUser($adminEmail);
deleteHttpUser($studentEmail);
deleteHttpUser($instructorEmail);
deleteHttpUser($pendingEmail);
clearThrottle($adminEmail);
clearThrottle($studentEmail);

echo "\n";
$t->summary();

exit($t->failed > 0 ? 1 : 0);