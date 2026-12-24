<?php
declare(strict_types=1);

use App\Security\Sanitizer;
use Tests\Suite;

return static function (Suite $t): void {
    $t->section('Sanitizer');

    $t->assertSame('Hello', Sanitizer::string('  Hello  '), 'Trims whitespace');
    $t->assertSame('alert', Sanitizer::string('<script>alert</script>'), 'Strips HTML tags');
    $t->assertSame('not-an-email', Sanitizer::email('not-an-email'), 'Malformed email sanitized');
    $t->assertSame(42, Sanitizer::int('42'), 'Numeric string cast to int');
    $t->assertSame(0, Sanitizer::int('abc'), 'Invalid int becomes 0');
};