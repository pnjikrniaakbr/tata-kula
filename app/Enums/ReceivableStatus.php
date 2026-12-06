<?php

declare(strict_types=1);

namespace App\Enums;

enum ReceivableStatus: string
{
    case UNPAID = 'UNPAID';
    case PARTIAL = 'PARTIAL';
    case PAID = 'PAID';
    case OVERDUE = 'OVERDUE';

    public function label(): string
    {
        return match ($this) {
            self::UNPAID => 'Belum Bayar',
            self::PARTIAL => 'Sebagian',
            self::PAID => 'Lunas',
            self::OVERDUE => 'Jatuh Tempo',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::PAID => 'bg-emerald-500/15 text-emerald-300',
            self::PARTIAL => 'bg-amber-500/15 text-amber-300',
            self::UNPAID, self::OVERDUE => 'bg-rose-500/15 text-rose-300',
        };
    }
}
