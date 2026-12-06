<?php

declare(strict_types=1);

namespace App\Services\Media;

/**
 * Aturan validasi upload gambar bersama: foto menu, bukti bayar, nota belanja.
 */
final class ImageUploadRules
{
    public const int MAX_KILOBYTES = 5120;

    /**
     * @return list<string>
     */
    public static function required(): array
    {
        return ['required', ...self::base()];
    }

    /**
     * @return list<string>
     */
    public static function optional(): array
    {
        return ['nullable', ...self::base()];
    }

    /**
     * @return list<string>
     */
    private static function base(): array
    {
        return ['image', 'mimes:jpeg,png,webp', 'max:'.self::MAX_KILOBYTES];
    }
}
