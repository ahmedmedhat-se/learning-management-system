<?php
declare(strict_types=1);

namespace App\Security;

final class Sanitizer
{
    public static function string(mixed $value): string
    {
        return trim(strip_tags((string) $value));
    }

    public static function email(mixed $value): string
    {
        return filter_var((string) $value, FILTER_SANITIZE_EMAIL);
    }

    public static function int(mixed $value): int
    {
        return (int) filter_var($value, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);
    }

    public static function html(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}