<?php
declare(strict_types=1);

namespace App\Core;

final class CourseStatus
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';

    public const ALL = [self::PENDING, self::APPROVED, self::REJECTED];

    public static function is(string $status): bool
    {
        return in_array($status, self::ALL, true);
    }

    public static function label(string $status): string
    {
        return match ($status) {
            self::PENDING => 'Pending review',
            self::APPROVED => 'Approved',
            self::REJECTED => 'Rejected',
            default => ucfirst($status),
        };
    }

    public static function badgeClass(string $status): string
    {
        return match ($status) {
            self::APPROVED => 'live',
            self::REJECTED => 'suspended',
            default => 'draft',
        };
    }
}