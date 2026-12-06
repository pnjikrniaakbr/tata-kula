<?php

declare(strict_types=1);

use App\Services\Media\CloudinaryService;
use App\Services\Media\Contracts\MediaServiceInterface;
use App\Services\Media\ImageUploadRules;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\Fakes\FakeMediaService;

it('resolves the interface to CloudinaryService as a singleton', function () {
    $service = app(MediaServiceInterface::class);

    expect($service)->toBeInstanceOf(CloudinaryService::class)
        ->and(app(MediaServiceInterface::class))->toBe($service);
});

it('boots without CLOUDINARY_URL and fails only when uploading', function () {
    config(['services.cloudinary.url' => null]);

    $service = app(MediaServiceInterface::class);

    expect($service->transformUrl('https://res.cloudinary.com/x/image/upload/a.webp', 'w_10'))
        ->toBe('https://res.cloudinary.com/x/image/upload/w_10/a.webp')
        ->and($service->deleteImage('tata-kula/menus/a'))->toBeFalse();

    $service->uploadImage(UploadedFile::fake()->image('a.jpg'), 'tata-kula/menus');
})->throws(RuntimeException::class, 'CLOUDINARY_URL belum dikonfigurasi.');

it('lets tests swap in the fake and records uploads', function () {
    $fake = new FakeMediaService;
    $this->app->instance(MediaServiceInterface::class, $fake);

    $url = app(MediaServiceInterface::class)->uploadImage(
        UploadedFile::fake()->image('rendang.jpg'),
        config('tatakula.cloudinary_folders.menus'),
    );

    expect($url)->toBe('https://res.cloudinary.com/demo/image/upload/v1/tata-kula/menus/rendang.webp');

    $fake->assertUploadedTo('tata-kula/menus');
    expect($fake->transformUrl($url, MediaServiceInterface::PRESET_THUMBNAIL))
        ->toBe('https://res.cloudinary.com/demo/image/upload/w_200,h_200,c_fill,q_auto,f_auto/v1/tata-kula/menus/rendang.webp');
});

it('validates uploads: jpeg, png, webp up to 5 MB', function (UploadedFile $file, bool $passes) {
    $validator = Validator::make(['photo' => $file], ['photo' => ImageUploadRules::required()]);

    expect($validator->passes())->toBe($passes);
})->with([
    'jpeg' => fn () => [UploadedFile::fake()->image('a.jpg'), true],
    'png' => fn () => [UploadedFile::fake()->image('a.png'), true],
    'webp' => fn () => [UploadedFile::fake()->image('a.webp'), true],
    'gif' => fn () => [UploadedFile::fake()->image('a.gif'), false],
    'pdf' => fn () => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), false],
    'too big' => fn () => [UploadedFile::fake()->image('a.jpg')->size(5121), false],
    'exactly 5 MB' => fn () => [UploadedFile::fake()->image('a.jpg')->size(5120), true],
]);

it('optional rules accept a missing file', function () {
    $validator = Validator::make([], ['photo' => ImageUploadRules::optional()]);

    expect($validator->passes())->toBeTrue();
});
