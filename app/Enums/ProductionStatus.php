<?php

declare(strict_types=1);

namespace App\Enums;

enum ProductionStatus: string
{
    case PENDING = 'PENDING';
    case PREPARING = 'PREPARING';
    case DELIVERED = 'DELIVERED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Menunggu',
            self::PREPARING => 'Diproses',
            self::DELIVERED => 'Terkirim',
        };
    }
}
