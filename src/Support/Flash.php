<?php
declare(strict_types=1);

namespace App\Support;

use App\Core\Session;

final class Flash
{
    public static function set(string $type, string $message): void
    {
        Session::set('_flash', ['type' => $type, 'message' => $message]);
    }

    public static function get(): ?array
    {
        $flash = Session::get('_flash');
        Session::remove('_flash');
        return $flash;
    }
}