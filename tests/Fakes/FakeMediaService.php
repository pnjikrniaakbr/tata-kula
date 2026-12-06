<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Services\Media\CloudinaryUrl;
use App\Services\Media\Contracts\MediaServiceInterface;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Assert;

class FakeMediaService implements MediaServiceInterface
{
    public const string CLOUD_BASE = 'https://res.cloudinary.com/demo/image/upload/v1';

    /** @var list<array{folder: string, name: string, url: string}> */
    public array $uploads = [];

    /** @var list<string> */
    public array $deleted = [];

    /** @var list<string> */
    public array $deletedUrls = [];

    public function uploadImage(UploadedFile $file, string $folder): string
    {
        $folder = trim($folder, '/');
        $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $url = self::CLOUD_BASE.'/'.$folder.'/'.$name.'.webp';

        $this->uploads[] = ['folder' => $folder, 'name' => $file->getClientOriginalName(), 'url' => $url];

        return $url;
    }

    public function deleteImage(string $publicId): bool
    {
        $this->deleted[] = $publicId;

        return true;
    }

    public function deleteByUrl(?string $url): void
    {
        $publicId = CloudinaryUrl::publicId($url);

        if ($url !== null && $publicId !== null) {
            $this->deletedUrls[] = $url;
            $this->deleted[] = $publicId;
        }
    }

    public function transformUrl(string $secureUrl, string $transformation): string
    {
        return CloudinaryUrl::transform($secureUrl, $transformation);
    }

    public function assertUploadedTo(string $folder): void
    {
        Assert::assertNotEmpty(
            array_filter($this->uploads, fn (array $upload): bool => $upload['folder'] === trim($folder, '/')),
            "Tidak ada unggahan ke folder [{$folder}].",
        );
    }

    public function assertNothingUploaded(): void
    {
        Assert::assertSame([], $this->uploads, 'Seharusnya tidak ada unggahan.');
    }

    public function assertNothingDeleted(): void
    {
        Assert::assertSame([], $this->deleted, 'Seharusnya tidak ada penghapusan.');
    }

    public function assertDeleted(string $publicId): void
    {
        Assert::assertContains($publicId, $this->deleted, "Public ID [{$publicId}] tidak dihapus.");
    }
}
