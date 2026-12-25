<?php
declare(strict_types=1);

use App\Core\Throttle;
use Tests\Suite;

return static function (Suite $t): void {
    $t->section('Throttle · configuration');

    $t->assertSame(5, Throttle::maxAttempts(), 'Max attempts reads from config');
    $t->assertSame(900, Throttle::lockoutSeconds(), 'Lockout seconds reads from config');

    $t->section('Throttle · lockout flow');

    $email = testEmail('throttle');
    $ip = '10.0.0.' . random_int(1, 254);

    $t->assertTrue(!Throttle::isLocked($email, $ip), 'Fresh email+IP not locked');
    $t->assertSame(5, Throttle::remainingAttempts($email, $ip), 'All 5 attempts available');

    for ($i = 1; $i <= 4; $i++) {
        Throttle::recordFailure($email, $ip);
        $t->assertTrue(!Throttle::isLocked($email, $ip), "Not locked after {$i} failure(s)");
        $t->assertSame(5 - $i, Throttle::remainingAttempts($email, $ip), "{$i} failure(s) → " . (5 - $i) . ' remaining');
    }

    Throttle::recordFailure($email, $ip);
    $t->assertTrue(Throttle::isLocked($email, $ip), 'Locked after 5 failures');
    $t->assertSame(0, Throttle::remainingAttempts($email, $ip), 'Zero remaining attempts');

    $t->assertTrue(Throttle::retryAfterSeconds($email, $ip) > 0, 'Retry-after is positive');

    $t->section('Throttle · success clears failures');

    $email2 = testEmail('success');
    $freshIp = '10.2.0.' . random_int(1, 254);

    for ($i = 1; $i <= 3; $i++) {
        Throttle::recordFailure($email2, $freshIp);
    }
    $t->assertSame(2, Throttle::remainingAttempts($email2, $freshIp), '2 remaining after 3 failures');

    Throttle::recordSuccess($email2, $freshIp);
    $t->assertSame(5, Throttle::remainingAttempts($email2, $freshIp), 'Failures cleared after success');
    $t->assertTrue(!Throttle::isLocked($email2, $freshIp), 'Not locked after success');

    $t->section('Throttle · IP shared across emails');

    $sharedIp = '10.1.0.' . random_int(1, 254);
    $emailA = testEmail('a');
    $emailB = testEmail('b');

    for ($i = 1; $i <= 4; $i++) {
        Throttle::recordFailure($emailA, $sharedIp);
    }
    Throttle::recordFailure($emailB, $sharedIp);

    $t->assertTrue(Throttle::isLocked($emailA, $sharedIp), 'Email A locked via shared IP');
    $t->assertTrue(Throttle::isLocked($emailB, $sharedIp), 'Email B locked via shared IP');

    $t->section('Cleanup');
    \App\Core\Database::connection()
        ->prepare('DELETE FROM login_attempts WHERE ip LIKE "10.%"')
        ->execute();
};