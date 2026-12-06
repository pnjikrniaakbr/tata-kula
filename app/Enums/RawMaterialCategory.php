<?php

declare(strict_types=1);

namespace App\Enums;

enum RawMaterialCategory: string
{
    case UNGGAS = 'unggas';
    case DAGING = 'daging';
    case SAYUR = 'sayur';
    case BUMBU = 'bumbu';
    case SEMBAKO = 'sembako';
    case KEMASAN = 'kemasan';
    case LAINNYA = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::UNGGAS => 'Unggas',
            self::DAGING => 'Daging',
            self::SAYUR => 'Sayur',
            self::BUMBU => 'Bumbu',
            self::SEMBAKO => 'Sembako',
            self::KEMASAN => 'Kemasan',
            self::LAINNYA => 'Lainnya',
        };
    }
}
