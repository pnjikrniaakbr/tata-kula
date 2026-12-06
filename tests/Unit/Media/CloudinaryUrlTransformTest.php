<?php

declare(strict_types=1);

use App\Services\Media\CloudinaryService;
use App\Services\Media\Contracts\MediaServiceInterface;

$base = 'https://res.cloudinary.com/elanputra/image/upload';

it('inserts the preset right after /upload/', function (string $preset, string $expectedSegment) use ($base) {
    $service = new CloudinaryService;

    $result = $service->transformUrl("{$base}/v1741234567/tata-kula/menus/rendang.webp", $preset);

    expect($result)->toBe("{$base}/{$expectedSegment}/v1741234567/tata-kula/menus/rendang.webp");
})->with([
    'thumbnail' => [MediaServiceInterface::PRESET_THUMBNAIL, 'w_200,h_200,c_fill,q_auto,f_auto'],
    'preview' => [MediaServiceInterface::PRESET_PREVIEW, 'w_800,c_limit,q_auto,f_auto'],
    'archive' => [MediaServiceInterface::PRESET_ARCHIVE, 'w_1200,c_limit,q_auto,f_auto'],
]);

it('handles urls without a version segment', function () use ($base) {
    $result = (new CloudinaryService)->transformUrl("{$base}/tata-kula/menus/rendang.webp", MediaServiceInterface::PRESET_THUMBNAIL);

    expect($result)->toBe("{$base}/w_200,h_200,c_fill,q_auto,f_auto/tata-kula/menus/rendang.webp");
});

it('is idempotent when the preset is already applied', function () use ($base) {
    $service = new CloudinaryService;
    $once = $service->transformUrl("{$base}/v1/a.webp", MediaServiceInterface::PRESET_PREVIEW);

    expect($service->transformUrl($once, MediaServiceInterface::PRESET_PREVIEW))->toBe($once);
});

it('returns non-cloudinary urls untouched', function (string $url) {
    expect((new CloudinaryService)->transformUrl($url, MediaServiceInterface::PRESET_THUMBNAIL))->toBe($url);
})->with([
    'other host' => 'https://example.com/image/upload/v1/a.webp',
    'lookalike host' => 'https://res.cloudinary.com.evil.test/image/upload/v1/a.webp',
    'no upload segment' => 'https://res.cloudinary.com/elanputra/image/fetch/a.webp',
    'local path' => '/storage/menus/a.webp',
]);

it('returns the url untouched for an empty transformation', function () use ($base) {
    $url = "{$base}/v1/a.webp";

    expect((new CloudinaryService)->transformUrl($url, ' / '))->toBe($url);
});
