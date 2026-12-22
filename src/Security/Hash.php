<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\App;

final class Hash
{
    public static function make(string $password): string
    {
        $algo = App::config('security.password_algo', PASSWORD_ARGON2ID);
        $options = App::config('security.password_options', []);
        return password_hash($password, $algo, $options);
    }

    public static function check(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}