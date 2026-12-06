<?php

declare(strict_types=1);

namespace App\Services\Media;

/**
 * Logika murni penyisipan transformasi URL Cloudinary, dipakai bersama
 * oleh CloudinaryService dan fake tes agar perilakunya tidak menyimpang.
 */
final class CloudinaryUrl
{
    private const string HOST = 'res.cloudinary.com';

    public static function transform(string $secureUrl, string $transformation): string
    {
        $transformation = trim($transformation, '/ ');

        if ($transformation === '' || ! self::isCloudinaryDeliveryUrl($secureUrl)) {
            return $secureUrl;
        }

        $marker = '/upload/';

        if (str_contains($secureUrl, $marker.$transformation.'/')) {
            return $secureUrl;
        }

        return substr_replace(
            $secureUrl,
            $marker.$transformation.'/',
            (int) strpos($secureUrl, $marker),
            strlen($marker),
        );
    }

    /**
     * Ambil public ID dari URL pengiriman Cloudinary (tanpa transformasi, versi, dan ekstensi).
     * Mengembalikan null untuk URL non-Cloudinary atau URL yang bukan aset terunggah.
     */
    public static function publicId(?string $url): ?string
    {
        if ($url === null || ! self::isCloudinaryDeliveryUrl($url)) {
            return null;
        }

        $path = (string) parse_url($url, PHP_URL_PATH);
        $afterUpload = substr($path, (int) strpos($path, '/upload/') + strlen('/upload/'));
        $segments = array_values(array_filter(explode('/', $afterUpload), static fn (string $segment): bool => $segment !== ''));

        while (count($segments) > 1 && (str_contains($segments[0], ',') || preg_match('/^[a-z]{1,3}_[^\/]+$/', $segments[0]) === 1)) {
            array_shift($segments);
        }

        if (count($segments) > 1 && preg_match('/^v\d+$/', $segments[0]) === 1) {
            array_shift($segments);
        }

        if ($segments === []) {
            return null;
        }

        $last = count($segments) - 1;
        $segments[$last] = (string) preg_replace('/\.[A-Za-z0-9]+$/', '', $segments[$last]);

        $publicId = rawurldecode(implode('/', $segments));

        return $publicId;
    }

    private static function isCloudinaryDeliveryUrl(string $url): bool
    {
        return parse_url($url, PHP_URL_HOST) === self::HOST
            && str_contains($url, '/upload/');
    }
}
