<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/Core/App.php';

use App\Core\App;
use App\Core\Validator;
use App\Security\Hash;

App::boot(dirname(__DIR__), [
    'app' => require dirname(__DIR__) . '/config/app.php',
    'database' => require dirname(__DIR__) . '/config/database.php',
    'security' => require dirname(__DIR__) . '/config/security.php',
]);

$passed = 0;
$failed = 0;

function assertTrue(bool $condition, string $message): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "PASS: {$message}\n";
    } else {
        $failed++;
        echo "FAIL: {$message}\n";
    }
}

$hash = Hash::make('Password123!');
assertTrue(Hash::check('Password123!', $hash), 'Password hashes and verifies');
assertTrue(!Hash::check('Wrong', $hash), 'Wrong password is rejected');

$validator = (new Validator(['email' => 'not-an-email']))->email('email');
assertTrue($validator->fails(), 'Validator rejects invalid email');

$validator = (new Validator(['name' => '']))->required('name');
assertTrue($validator->fails(), 'Validator rejects empty required field');

echo "\n{$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);