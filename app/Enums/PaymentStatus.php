<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentStatus: string
{
    case PAID = 'PAID';
    case PARTIAL = 'PARTIAL';
    case UNPAID = 'UNPAID';

    public function label(): string
    {
        return match ($this) {
            self::PAID => 'Lunas',
            self::PARTIAL => 'Sebagian',
            self::UNPAID => 'Belum Bayar',
        };
    }
}
