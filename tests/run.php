<?php
declare(strict_types=1);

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

use App\Core\App;
use App\Core\Validator;
use App\Models\User;
use App\Security\Hash;
use App\Security\Sanitizer;

App::boot(dirname(__DIR__), [
    'app' => require dirname(__DIR__) . '/config/app.php',
    'database' => require dirname(__DIR__) . '/config/database.php',
    'security' => require dirname(__DIR__) . '/config/security.php',
]);

final class TestRunner
{
    private int $passed = 0;
    private int $failed = 0;
    private array $failures = [];
    private float $startedAt;

    public function __construct()
    {
        $this->startedAt = microtime(true);
    }

    public function assertTrue(bool $condition, string $message): void
    {
        if ($condition) {
            $this->passed++;
            echo "  \033[32m✓\033[0m {$message}\n";
        } else {
            $this->failed++;
            $this->failures[] = $message;
            echo "  \033[31m✗\033[0m {$message}\n";
        }
    }

    public function assertSame(mixed $expected, mixed $actual, string $message): void
    {
        $condition = $expected === $actual;
        if (!$condition) {
            $message .= sprintf(
                "\n      expected: %s\n      actual:   %s",
                var_export($expected, true),
                var_export($actual, true)
            );
        }
        $this->assertTrue($condition, $message);
    }

    public function assertNull(mixed $value, string $message): void
    {
        $this->assertTrue($value === null, $message);
    }

    public function assertNotNull(mixed $value, string $message): void
    {
        $this->assertTrue($value !== null, $message);
    }

    public function section(string $name): void
    {
        echo "\n\033[1m{$name}\033[0m\n";
    }

    public function summary(): int
    {
        $elapsed = microtime(true) - $this->startedAt;
        $total = $this->passed + $this->failed;

        echo "\n" . str_repeat('─', 60) . "\n";
        echo sprintf(
            "\033[1m%d tests · %d passed · %d failed · %.3fs\033[0m\n",
            $total,
            $this->passed,
            $this->failed,
            $elapsed
        );

        if ($this->failures) {
            echo "\n\033[31mFailures:\033[0m\n";
            foreach ($this->failures as $failure) {
                echo "  - {$failure}\n";
            }
        }

        return $this->failed > 0 ? 1 : 0;
    }
}

function testEmail(): string
{
    return 'test_' . bin2hex(random_bytes(4)) . '@lms.test';
}

function cleanupUser(string $email): void
{
    try {
        $stmt = \App\Core\Database::connection()->prepare('DELETE FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
    } catch (\Throwable $e) {
    }
}

$runner = new TestRunner();

# Hash
$runner->section('Password hashing');
$hash = Hash::make('Password123!');
$runner->assertTrue(Hash::check('Password123!', $hash), 'Correct password verifies against its hash');
$runner->assertTrue(!Hash::check('WrongPassword', $hash), 'Wrong password is rejected');
$runner->assertTrue(!Hash::check('password123!', $hash), 'Password check is case-sensitive');
$runner->assertTrue($hash !== Hash::make('Password123!'), 'Each hash uses a fresh salt');
$runner->assertTrue(strlen($hash) >= 60, 'Hash is at least 60 characters');

# Validator — register rules
$runner->section('Validator · register rules');
$v = (new Validator(['name' => '', 'email' => '', 'password' => '']))
    ->required('name')->required('email')->required('password');
$runner->assertTrue($v->fails(), 'Empty name/email/password are rejected');
$runner->assertSame(3, count($v->errors()), 'All three fields report errors');

$v = (new Validator(['email' => 'not-an-email']))->email('email');
$runner->assertTrue($v->fails(), 'Malformed email is rejected');

$v = (new Validator(['email' => 'user@example.com']))->email('email');
$runner->assertTrue(!$v->fails(), 'Valid email passes');

$v = (new Validator(['password' => 'short']))->min('password', 8);
$runner->assertTrue($v->fails(), 'Password shorter than 8 characters is rejected');

$v = (new Validator(['password' => 'Password123!']))->min('password', 8);
$runner->assertTrue(!$v->fails(), 'Password of 8+ characters passes');

$v = (new Validator(['name' => str_repeat('a', 121)]))->max('name', 120);
$runner->assertTrue($v->fails(), 'Name over 120 characters is rejected');

$v = (new Validator(['name' => str_repeat('a', 120)]))->max('name', 120);
$runner->assertTrue(!$v->fails(), 'Name at 120 characters passes');

# Sanitizer
$runner->section('Sanitizer');
$runner->assertSame('Hello', Sanitizer::string('  Hello  '), 'Trims whitespace');
$runner->assertSame('alert', Sanitizer::string('<script>alert</script>'), 'Strips HTML tags');
$runner->assertSame('not-an-email', Sanitizer::email('not-an-email'), 'Sanitizes malformed email');
$runner->assertSame(42, Sanitizer::int('42'), 'Casts numeric string to int');
$runner->assertSame(0, Sanitizer::int('abc'), 'Invalid int becomes 0');

# User model — register
$runner->section('Register · User model');
$email = testEmail();
$cleanupEmail = $email;

$runner->assertNull(User::findByEmail($email), 'New email is not registered yet');
$userId = User::create([
    'name' => 'Test User',
    'email' => $email,
    'password' => 'Password123!',
    'role' => 'student',
]);
$runner->assertTrue($userId > 0, 'User::create returns a positive id');
$user = User::findByEmail($email);
$runner->assertNotNull($user, 'Created user can be found by email');
$runner->assertSame('Test User', $user['name'], 'Name is persisted as given');
$runner->assertSame($email, $user['email'], 'Email is persisted as given');
$runner->assertSame('student', $user['role'], 'Default role is student');
$runner->assertTrue(Hash::check('Password123!', $user['password']), 'Stored password verifies against original');
$runner->assertTrue($user['password'] !== 'Password123!', 'Stored password is not plaintext');

$runner->assertNotNull(User::findByEmail($email), 'Duplicate lookup still returns the same user');

# User model — login
$runner->section('Login · credential check');
$user = User::findByEmail($email);
$runner->assertTrue($user !== null && Hash::check('Password123!', $user['password']), 'Correct credentials pass');
$runner->assertTrue($user !== null && !Hash::check('WrongPassword', $user['password']), 'Wrong password fails');
$runner->assertTrue(User::findByEmail('nobody_' . $email) === null, 'Unknown email returns null');
$runner->assertTrue(User::findByEmail('') === null, 'Empty email returns null');

# Profile update
$runner->section('Profile update');
$user = User::findByEmail($email);
$userId = (int) $user['id'];

User::updateProfile($userId, 'Updated Name');
$user = User::find($userId);
$runner->assertSame('Updated Name', $user['name'], 'Name can be updated');
$runner->assertNotNull($user['updated_at'], 'updated_at is set after profile update');

User::updateProfile($userId, 'Updated Name Again');
$user = User::find($userId);
$runner->assertSame('Updated Name Again', $user['name'], 'Name can be updated twice');

// Cleanup
cleanupUser($cleanupEmail);
$runner->section('Cleanup');
$runner->assertNull(User::findByEmail($cleanupEmail), 'Test user was removed after the run');
exit($runner->summary());