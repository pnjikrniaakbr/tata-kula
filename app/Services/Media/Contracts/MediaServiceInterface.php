<?php

declare(strict_types=1);

namespace App\Services\Media\Contracts;

use Illuminate\Http\UploadedFile;

interface MediaServiceInterface
{
    /** Thumbnail kartu menu POS (DESIGN 6.2). */
    public const string PRESET_THUMBNAIL = 'w_200,h_200,c_fill,q_auto,f_auto';

    /** Preview bukti transfer kasbon (DESIGN 6.2). */
    public const string PRESET_PREVIEW = 'w_800,c_limit,q_auto,f_auto';

    /** Arsip foto nota belanja dapur (DESIGN 6.2). */
    public const string PRESET_ARCHIVE = 'w_1200,c_limit,q_auto,f_auto';

    /**
     * Unggah gambar ke folder Cloudinary dan kembalikan HTTPS URL.
     */
    public function uploadImage(UploadedFile $file, string $folder): string;

    /**
     * Hapus gambar berdasarkan public ID. False bila gagal atau tidak ditemukan.
     */
    public function deleteImage(string $publicId): bool;

    /**
     * Hapus gambar berdasarkan URL Cloudinary-nya. Aman dipanggil dengan null, URL non-Cloudinary,
     * atau saat Cloudinary tidak dapat dijangkau: kegagalan dilaporkan, tidak dilempar.
     */
    public function deleteByUrl(?string $url): void;

    /**
     * Sisipkan string transformasi setelah `/upload/`. URL non-Cloudinary dikembalikan apa adanya.
     */
    public function transformUrl(string $secureUrl, string $transformation): string;
}
