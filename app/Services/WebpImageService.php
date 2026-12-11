<?php

namespace App\Services;

use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class WebpImageService
{
    private const MAX_DIMENSION = 6000;

    private const MAX_PIXELS = 25000000;

    private const CONVERTIBLE_MIMES = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/bmp',
    ];

    /**
     * Simpan file unggahan admin; konversi otomatis ke WebP jika berupa gambar raster.
     */
    public function storeUploadedFile(FileUpload $component, TemporaryUploadedFile $file, int $quality = 85): ?string
    {
        $mime = strtolower((string) $file->getMimeType());
        $directory = trim((string) $component->getDirectory(), '/');
        $diskName = $component->getDiskName();
        $visibility = $component->getVisibility();
        $baseName = pathinfo((string) $component->getUploadedFileNameForStorage($file), PATHINFO_FILENAME);

        if ($baseName === '') {
            $baseName = (string) Str::ulid();
        }

        if (in_array($mime, self::CONVERTIBLE_MIMES, true) && function_exists('imagewebp')) {
            $webpBinary = $this->convertToWebp($file, $mime, $quality);

            if ($webpBinary !== null) {
                $filename = $baseName . '.webp';
                $path = $directory !== '' ? "{$directory}/{$filename}" : $filename;

                $component->getDisk()->put($path, $webpBinary, $visibility);

                return $path;
            }
        }

        $storeMethod = $visibility === 'public' ? 'storePubliclyAs' : 'storeAs';
        $storedName = $component->getUploadedFileNameForStorage($file);

        return $file->{$storeMethod}($directory, $storedName, $diskName);
    }

    /**
     * Konversi isi file gambar menjadi binary WebP menggunakan GD.
     */
    public function convertToWebp(TemporaryUploadedFile $file, string $mime = '', int $quality = 85): ?string
    {
        $realPath = $file->getRealPath();
        $rawBinary = ($realPath && is_file($realPath)) ? @file_get_contents($realPath) : $file->get();

        if (! is_string($rawBinary) || $rawBinary === '') {
            return null;
        }

        // Cegah decompression bomb / lonjakan RAM pada gambar berdimensi ekstrem.
        $dimensions = @getimagesizefromstring($rawBinary);
        if (
            ! is_array($dimensions)
            || ($dimensions[0] ?? 0) <= 0
            || ($dimensions[1] ?? 0) <= 0
            || $dimensions[0] > self::MAX_DIMENSION
            || $dimensions[1] > self::MAX_DIMENSION
            || ($dimensions[0] * $dimensions[1]) > self::MAX_PIXELS
        ) {
            return null;
        }

        $image = @imagecreatefromstring($rawBinary);
        if (! $image) {
            return null;
        }

        if ($realPath && is_file($realPath) && in_array($mime, ['image/jpeg', 'image/jpg'], true)) {
            $image = $this->fixExifOrientation($image, $realPath);
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        $encoded = imagewebp($image, null, max(1, min(100, $quality)));
        $webpBinary = ob_get_clean();
        imagedestroy($image);

        if (! $encoded || ! is_string($webpBinary) || $webpBinary === '') {
            return null;
        }

        return $webpBinary;
    }

    /**
     * Perbaiki rotasi foto JPEG berdasarkan metadata EXIF jika tersedia.
     */
    private function fixExifOrientation(\GdImage $image, string $path): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        return match ($orientation) {
            3 => imagerotate($image, 180, 0) ?: $image,
            6 => imagerotate($image, -90, 0) ?: $image,
            8 => imagerotate($image, 90, 0) ?: $image,
            default => $image,
        };
    }
}
