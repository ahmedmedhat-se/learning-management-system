<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\App;
use App\Core\Session;

final class Csrf
{
    public static function token(): string
    {
        $name = App::config('security.csrf_token_name', '_csrf');
        if (!Session::has($name)) {
            Session::set($name, bin2hex(random_bytes(32)));
        }
        return Session::get($name);
    }

    public static function field(): string
    {
        $name = App::config('security.csrf_token_name', '_csrf');
        return '<input type="hidden" name="' . $name . '" value="' . self::token() . '">';
    }

    public static function verify(?string $token): bool
    {
        $name = App::config('security.csrf_token_name', '_csrf');
        $stored = Session::get($name);
        return is_string($stored) && is_string($token) && hash_equals($stored, $token);
    }
}