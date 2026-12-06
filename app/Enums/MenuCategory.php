<?php

declare(strict_types=1);

namespace App\Enums;

enum MenuCategory: string
{
    case MAKANAN = 'makanan';
    case MINUMAN = 'minuman';
    case PAKET_KATERING = 'paket_katering';
    case PELENGKAP = 'pelengkap';

    public function label(): string
    {
        return match ($this) {
            self::MAKANAN => 'Makanan',
            self::MINUMAN => 'Minuman',
            self::PAKET_KATERING => 'Paket Katering',
            self::PELENGKAP => 'Pelengkap',
        };
    }
}
