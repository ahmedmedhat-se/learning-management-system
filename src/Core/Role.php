<?php

declare(strict_types=1);

namespace App\Core;

final class Role
{
    public const STUDENT = 'student';
    public const TEACHER_ASSISTANT = 'teacher_assistant';
    public const INSTRUCTOR = 'instructor';
    public const ADMIN = 'admin';

    public const ALL = [self::STUDENT, self::TEACHER_ASSISTANT, self::INSTRUCTOR, self::ADMIN];

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';

    public const ALL_STATUSES = [self::STATUS_PENDING, self::STATUS_ACTIVE, self::STATUS_SUSPENDED];

    public static function is(string $role): bool
    {
        return in_array($role, self::ALL, true);
    }

    public static function label(string $role): string
    {
        return match ($role) {
            self::ADMIN => 'Administrator',
            self::INSTRUCTOR => 'Instructor',
            self::TEACHER_ASSISTANT => 'Teacher Assistant',
            self::STUDENT => 'Student',
            default => ucfirst($role),
        };
    }

    public static function navItems(string $role): array
    {
        $items = [
            ['path' => '/courses', 'label' => 'Catalog', 'icon' => 'collection'],
        ];

        if ($role !== self::ADMIN) {
            $items[] = ['path' => '/dashboard', 'label' => 'Dashboard', 'icon' => 'speedometer2'];
        }

        if ($role === self::INSTRUCTOR) {
            $items[] = ['path' => '/teach', 'label' => 'Instructor Studio', 'icon' => 'easel'];
        }

        if ($role === self::TEACHER_ASSISTANT) {
            $items[] = ['path' => '/assistant', 'label' => 'Assistant Studio', 'icon' => 'clipboard-check'];
        }

        if ($role === self::ADMIN) {
            $items[] = ['path' => '/admin', 'label' => 'Admin', 'icon' => 'shield-lock'];
            $items[] = ['path' => '/admin/approvals', 'label' => 'Approvals', 'icon' => 'inbox'];
        }

        return $items;
    }

    public static function dropdownItems(string $role): array
    {
        $items = [
            ['path' => '/profile', 'label' => 'My profile', 'icon' => 'person-circle'],
        ];

        if ($role !== self::ADMIN) {
            $items[] = ['path' => '/dashboard', 'label' => 'Dashboard', 'icon' => 'speedometer2'];
        }

        if ($role === self::INSTRUCTOR) {
            $items[] = ['path' => '/teach', 'label' => 'Instructor Studio', 'icon' => 'easel'];
        }

        if ($role === self::TEACHER_ASSISTANT) {
            $items[] = ['path' => '/assistant', 'label' => 'Assistant Studio', 'icon' => 'clipboard-check'];
        }

        if ($role === self::ADMIN) {
            $items[] = ['path' => '/admin', 'label' => 'Administration', 'icon' => 'shield-lock'];
            $items[] = ['path' => '/admin/approvals', 'label' => 'Approval queue', 'icon' => 'inbox'];
            $items[] = ['path' => '/admin/assistants', 'label' => 'Teacher assistants', 'icon' => 'people'];
        }

        return $items;
    }

    public static function canCreateCourses(string $role): bool
    {
        return $role === self::INSTRUCTOR;
    }

    public static function canUploadMaterials(string $role): bool
    {
        return $role === self::TEACHER_ASSISTANT || $role === self::INSTRUCTOR || $role === self::ADMIN;
    }

    public static function canEnroll(string $role): bool
    {
        return $role === self::STUDENT;
    }

    public static function canAccessAdmin(string $role): bool
    {
        return $role === self::ADMIN;
    }

    public static function footerColumns(string $role): array
    {
        return match ($role) {
            self::ADMIN => [
                'heading' => 'Administration',
                'items' => [
                    ['path' => '/admin', 'label' => 'Users & roles'],
                    ['path' => '/admin/approvals', 'label' => 'Approval queue'],
                    ['path' => '/admin/assistants', 'label' => 'Teacher assistants'],
                    ['path' => '/courses', 'label' => 'Course catalog'],
                ],
            ],
            self::INSTRUCTOR => [
                'heading' => 'Teaching',
                'items' => [
                    ['path' => '/teach', 'label' => 'Instructor Studio'],
                    ['path' => '/courses', 'label' => 'Course catalog'],
                    ['path' => '/dashboard', 'label' => 'Dashboard'],
                    ['path' => '/profile', 'label' => 'My profile'],
                ],
            ],
            self::TEACHER_ASSISTANT => [
                'heading' => 'Assistant',
                'items' => [
                    ['path' => '/assistant', 'label' => 'Assistant Studio'],
                    ['path' => '/courses', 'label' => 'Course catalog'],
                    ['path' => '/profile', 'label' => 'My profile'],
                ],
            ],
            default => [
                'heading' => 'Learning',
                'items' => [
                    ['path' => '/courses', 'label' => 'Course catalog'],
                    ['path' => '/dashboard', 'label' => 'Dashboard'],
                    ['path' => '/profile', 'label' => 'My profile'],
                ],
            ],
        };
    }

    public static function footerAccount(string $role): array
    {
        if (self::is($role)) {
            return [
                'heading' => 'Account',
                'items' => [
                    ['path' => '/profile', 'label' => 'My profile'],
                    ['path' => '/logout', 'label' => 'Sign out', 'method' => 'post'],
                ],
            ];
        }

        return [
            'heading' => 'Account',
            'items' => [
                ['path' => '/login', 'label' => 'Sign in'],
                ['path' => '/register', 'label' => 'Create account'],
            ],
        ];
    }
}