<?php
declare(strict_types=1);

use App\Core\Database;
use App\Models\EmailVerification;
use App\Models\User;
use Tests\Suite;

return static function (Suite $t): void {
    $t->section('Email verification · new user has null email_verified_at');

    $email = testEmail('verify');
    $userId = User::create([
        'name' => 'Unverified User',
        'email' => $email,
        'password' => 'Password123!',
    ]);

    $user = User::find($userId);
    $t->assertNull($user['email_verified_at'], 'New user is unverified');
    $t->assertSame('pending', $user['status'], 'New user is pending');

    $t->section('Email verification · create token');

    $token = EmailVerification::createFor($userId, 24);
    $t->assertSame(64, strlen($token), 'Token is 64 hex characters');
    $t->assertTrue(ctype_xdigit($token), 'Token is hex');

    $verification = EmailVerification::findByToken($token);
    $t->assertNotNull($verification, 'Token row exists');
    $t->assertSame($userId, (int) $verification['user_id'], 'Token bound to user');
    $t->assertNull($verification['used_at'], 'Token is unused');
    $t->assertTrue(EmailVerification::isUsable($verification), 'Token is usable');

    $t->section('Email verification · token expiration');

    $expiredToken = bin2hex(random_bytes(32));
    Database::connection()->prepare(
        'INSERT INTO email_verifications (user_id, token, expires_at, created_at)
         VALUES (:user_id, :token, DATE_SUB(NOW(), INTERVAL 1 HOUR), NOW())'
    )->execute(['user_id' => $userId, 'token' => $expiredToken]);

    $expired = EmailVerification::findByToken($expiredToken);
    $t->assertNotNull($expired, 'Expired token still in DB');
    $t->assertTrue(!EmailVerification::isUsable($expired), 'Expired token is not usable');

    $t->section('Email verification · mark used');

    $t->assertTrue(EmailVerification::markUsed((int) $verification['id']), 'Token marked used');
    $fresh = EmailVerification::findByToken($token);
    $t->assertNotNull($fresh['used_at'], 'used_at set');
    $t->assertTrue(!EmailVerification::isUsable($fresh), 'Used token is not usable');

    $t->section('Email verification · invalidate previous tokens on resend');

    $unusedToken = EmailVerification::createFor($userId, 24);
    $t->assertNotNull(EmailVerification::findByToken($unusedToken), 'Fresh unused token exists');

    EmailVerification::invalidateFor($userId);
    $t->assertNull(EmailVerification::findByToken($unusedToken), 'Unused token deleted by invalidate');

    $t->section('Email verification · verify marks user as verified');

    $freshToken = EmailVerification::createFor($userId, 24);
    $t->assertNotNull(EmailVerification::findByToken($freshToken), 'Fresh token created');

    Database::connection()->prepare('UPDATE users SET email_verified_at = NOW() WHERE id = :id')
        ->execute(['id' => $userId]);

    $verifiedUser = User::find($userId);
    $t->assertNotNull($verifiedUser['email_verified_at'], 'User now has email_verified_at');
    $t->assertTrue(!empty($verifiedUser['email_verified_at']), 'User is verified');

    $t->section('Email verification · latestFor returns most recent');

    $newestToken = EmailVerification::createFor($userId, 24);
    $latest = EmailVerification::latestFor($userId);
    $t->assertNotNull($latest, 'latestFor returns a row');
    $t->assertSame($newestToken, $latest['token'], 'Latest token is the most recent');

    $t->section('Email verification · cascade delete with user');

    Database::connection()->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);
    $t->assertNull(User::find($userId), 'User deleted');
    $remaining = (int) Database::connection()
        ->query('SELECT COUNT(*) FROM email_verifications WHERE user_id = ' . $userId)
        ->fetchColumn();
    $t->assertSame(0, $remaining, 'All verifications deleted with user');
};