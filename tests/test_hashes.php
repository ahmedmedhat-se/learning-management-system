<?php
declare(strict_types=1);

use App\Security\Hash;
use Tests\Suite;

return static function (Suite $t): void {
    $t->section('Password hashing');

    $hash = Hash::make('Password123!');
    $t->assertTrue(Hash::check('Password123!', $hash), 'Correct password verifies');
    $t->assertTrue(!Hash::check('WrongPassword', $hash), 'Wrong password rejected');
    $t->assertTrue(!Hash::check('password123!', $hash), 'Password check is case-sensitive');
    $t->assertTrue($hash !== Hash::make('Password123!'), 'Each hash uses a fresh salt');
    $t->assertTrue(strlen($hash) >= 60, 'Hash is at least 60 characters');
};