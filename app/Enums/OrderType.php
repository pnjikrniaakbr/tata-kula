<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderType: string
{
    case DINE_IN = 'DINE_IN';
    case TAKEAWAY = 'TAKEAWAY';
    case CATERING = 'CATERING';

    public function label(): string
    {
        return match ($this) {
            self::DINE_IN => 'Makan di Tempat',
            self::TAKEAWAY => 'Bungkus',
            self::CATERING => 'Katering',
        };
    }
}
