<?php
declare(strict_types=1);

return [
    'session_name' => 'lms_session',
    'session_lifetime' => 7200,
    'session_idle_timeout' => 1800,
    'cookie_secure' => false,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'csrf_token_name' => '_csrf',
    'password_algo' => PASSWORD_ARGON2ID,
    'password_options' => [],
    'login_max_attempts' => 5,
    'login_lockout_seconds' => 900,
    'register_max_attempts' => 10,
    'register_lockout_seconds' => 3600,
];