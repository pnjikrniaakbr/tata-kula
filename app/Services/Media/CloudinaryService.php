<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Services\Media\Contracts\MediaServiceInterface;
use Cloudinary\Cloudinary;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use Throwable;

class CloudinaryService implements MediaServiceInterface
{
    public function __construct(private ?Cloudinary $client = null) {}

    public function uploadImage(UploadedFile $file, string $folder): string
    {
        $path = $file->getRealPath();

        if ($path === false) {
            throw new RuntimeException('Berkas unggahan tidak dapat dibaca.');
        }

        $response = $this->client()->uploadApi()->upload($path, [
            'folder' => trim($folder, '/'),
            'resource_type' => 'image',
            'format' => 'webp',
            'transformation' => ['quality' => 'auto'],
        ]);

        $secureUrl = $response['secure_url'] ?? null;

        if (! is_string($secureUrl) || ! str_starts_with($secureUrl, 'https://')) {
            throw new RuntimeException('Cloudinary tidak mengembalikan secure_url yang valid.');
        }

        return $secureUrl;
    }

    public function deleteImage(string $publicId): bool
    {
        try {
            $response = $this->client()->uploadApi()->destroy($publicId, ['resource_type' => 'image']);
        } catch (Throwable) {
            return false;
        }

        return ($response['result'] ?? null) === 'ok';
    }

    public function deleteByUrl(?string $url): void
    {
        try {
            $publicId = CloudinaryUrl::publicId($url);

            if ($publicId !== null) {
                $this->deleteImage($publicId);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function transformUrl(string $secureUrl, string $transformation): string
    {
        return CloudinaryUrl::transform($secureUrl, $transformation);
    }

    /**
     * Klien dibuat malas agar aplikasi tetap bisa boot tanpa CLOUDINARY_URL.
     */
    private function client(): Cloudinary
    {
        if ($this->client instanceof Cloudinary) {
            return $this->client;
        }

        $url = config('services.cloudinary.url');

        if (! is_string($url) || $url === '') {
            throw new RuntimeException('CLOUDINARY_URL belum dikonfigurasi.');
        }

        return $this->client = new Cloudinary($url);
    }
}
