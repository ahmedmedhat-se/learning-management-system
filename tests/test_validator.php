<?php
declare(strict_types=1);

use App\Core\Validator;
use Tests\Suite;

return static function (Suite $t): void {
    $t->section('Validator · register rules');

    $v = (new Validator(['name' => '', 'email' => '', 'password' => '']))
        ->required('name')->required('email')->required('password');
    $t->assertTrue($v->fails(), 'Empty fields rejected');
    $t->assertSame(3, count($v->errors()), 'All three fields report errors');

    $v = (new Validator(['email' => 'not-an-email']))->email('email');
    $t->assertTrue($v->fails(), 'Malformed email rejected');

    $v = (new Validator(['email' => 'user@example.com']))->email('email');
    $t->assertTrue(!$v->fails(), 'Valid email passes');

    $v = (new Validator(['password' => 'short']))->min('password', 8);
    $t->assertTrue($v->fails(), 'Password shorter than 8 rejected');

    $v = (new Validator(['password' => 'Password123!']))->min('password', 8);
    $t->assertTrue(!$v->fails(), 'Password of 8+ passes');

    $v = (new Validator(['name' => str_repeat('a', 121)]))->max('name', 120);
    $t->assertTrue($v->fails(), 'Name over 120 rejected');

    $v = (new Validator(['name' => str_repeat('a', 120)]))->max('name', 120);
    $t->assertTrue(!$v->fails(), 'Name at 120 passes');
};