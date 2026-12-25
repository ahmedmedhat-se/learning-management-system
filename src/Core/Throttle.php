<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\LoginAttempt;

final class Throttle
{
    public static function maxAttempts(): int
    {
        return (int) App::config('security.login_max_attempts', 5);
    }

    public static function lockoutSeconds(): int
    {
        return (int) App::config('security.login_lockout_seconds', 900);
    }

    public static function isLocked(string $email, string $ip): bool
    {
        $failures = LoginAttempt::recentFailures($email, $ip, self::lockoutSeconds());
        return $failures >= self::maxAttempts();
    }

    public static function remainingAttempts(string $email, string $ip): int
    {
        $failures = LoginAttempt::recentFailures($email, $ip, self::lockoutSeconds());
        return max(0, self::maxAttempts() - $failures);
    }

    public static function retryAfterSeconds(string $email, string $ip): int
    {
        $last = LoginAttempt::lastFailureAt($email, $ip);
        if ($last === null) {
            return 0;
        }
        $elapsed = time() - strtotime($last);
        return max(0, self::lockoutSeconds() - $elapsed);
    }

    public static function recordFailure(string $email, string $ip): void
    {
        LoginAttempt::record($email, $ip, false);
    }

    public static function recordSuccess(string $email, string $ip): void
    {
        LoginAttempt::record($email, $ip, true);
        LoginAttempt::clearSuccessful($email, $ip);
    }

    public static function prune(): void
    {
        LoginAttempt::pruneOlderThan(7);
    }
}