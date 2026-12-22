<?php
namespace Lumina;
final class Csrf {
    public static function token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
    public static function check(mixed $t): bool { return is_string($t) && hash_equals(self::token(), $t); }
}
