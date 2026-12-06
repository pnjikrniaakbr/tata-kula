<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case OWNER = 'owner';
    case CASHIER = 'cashier';
    case KITCHEN = 'kitchen';

    public function label(): string
    {
        return match ($this) {
            self::OWNER => 'Pemilik',
            self::CASHIER => 'Kasir',
            self::KITCHEN => 'Dapur',
        };
    }

    /**
     * Get the default home route name for this role.
     */
    public function homeRouteName(): string
    {
        return match ($this) {
            self::OWNER, self::CASHIER, self::KITCHEN => 'dashboard',
        };
    }
}
