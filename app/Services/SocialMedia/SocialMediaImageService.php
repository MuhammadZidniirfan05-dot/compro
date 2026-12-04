<?php

namespace App\Services\SocialMedia;

use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SocialMediaImageService
{
    private const OUTPUT_WIDTH = 1080;

    private const MIN_HEIGHT = 566;

    private const MAX_HEIGHT = 1350;

    private const MAX_SOURCE_BYTES = 10 * 1024 * 1024;

    private const MAX_OUTPUT_BYTES = 4 * 1024 * 1024;

    private const MAX_SOURCE_PIXELS = 50000000;

    private const OUTPUT_DIRECTORY =
        'social-media/generated';

    /**
     * Menghasilkan gambar JPEG untuk media sosial.
     *
     * Gambar asli tidak diubah atau dihapus.
     */
    public function prepare(
        string $sourcePath
    ): string {

        $this->validateSourcePath(
            $sourcePath
        );

        $disk = Storage::disk('public');

        if (! $disk->exists($sourcePath)) {

            throw new MetaApiException(
                'image_not_found',
                'Gambar sumber tidak ditemukan.'
            );

        }

        if (
            $disk->size($sourcePath)
                > self::MAX_SOURCE_BYTES
        ) {

            throw new MetaApiException(
                'source_image_too_large',
                'Ukuran gambar sumber melebihi 10 MB.'
            );

        }

        $binary = $disk->get(
            $sourcePath
        );

        if (
            ! is_string($binary)
            || $binary === ''
            || strlen($binary)
                > self::MAX_SOURCE_BYTES
        ) {

            throw new MetaApiException(
                'invalid_image_data',
                'Data gambar sumber tidak valid.'
            );

        }

        // Memeriksa format dan dimensi gambar.

        $information = @getimagesizefromstring(
            $binary
        );

        if ($information === false) {

            throw new MetaApiException(
                'invalid_source_image',
                'File bukan gambar yang valid.'
            );

        }

        $mime = $information['mime'] ?? '';

        if (! in_array(
            $mime,
            [
                'image/jpeg',
                'image/png',
                'image/webp',
            ],
            true
        )) {

            throw new MetaApiException(
                'unsupported_image_format',
                'Format gambar harus JPEG, PNG, atau WebP.'
            );

        }

        $width = (int) $information[0];

        $height = (int) $information[1];

        if (
            $width < 1
            || $height < 1
            || $width * $height
                > self::MAX_SOURCE_PIXELS
        ) {

            throw new MetaApiException(
                'invalid_image_dimensions',
                'Resolusi gambar melebihi batas pemrosesan.'
            );

        }

        // Identitas gambar berdasarkan isi file.
        // Gambar yang sama tidak perlu dikonversi ulang.

        $hash = hash(
            'sha256',
            'batani-jpeg-v1:' . $binary
        );

        $outputPath = self::OUTPUT_DIRECTORY
            . '/'
            . $hash
            . '.jpg';

        if ($disk->exists($outputPath)) {

            $existing = $disk->get(
                $outputPath
            );

            if (
                is_string($existing)
                && $this->isValidOutput($existing)
            ) {

                return $outputPath;

            }
        }

        // Memastikan PHP GD tersedia.

        if (
            ! extension_loaded('gd')
            || ! function_exists('imagecreatefromstring')
            || ! function_exists('imagejpeg')
        ) {

            throw new MetaApiException(
                'gd_not_available',
                'Ekstensi PHP GD belum tersedia.'
            );

        }

        $this->assertMemoryAvailable(
            $width,
            $height
        );

        // Membaca gambar menggunakan GD.

        $source = @imagecreatefromstring(
            $binary
        );

        if (! $source instanceof GdImage) {

            throw new MetaApiException(
                'image_decode_failed',
                'Gambar tidak dapat diproses oleh PHP GD.'
            );

        }

        // Menyesuaikan orientasi foto JPEG.

        if ($mime === 'image/jpeg') {

            $source = $this->correctOrientation(
                $source,
                $binary
            );

        }

        $canvas = $this->createCanvas(
            $source
        );

        // Menghasilkan JPEG dengan kompresi otomatis.

        $jpeg = $this->encodeJpeg(
            $canvas
        );

        unset($canvas, $source);

        // Menyimpan hasil tanpa menimpa gambar asli.

        $temporaryPath = self::OUTPUT_DIRECTORY
            . '/tmp-'
            . Str::uuid()
            . '.jpg';

        try {

            $saved = $disk->put(
                $temporaryPath,
                $jpeg,
                'public'
            );

            if (! $saved) {

                throw new MetaApiException(
                    'image_storage_failed',
                    'Gambar hasil konversi gagal disimpan.'
                );

            }

            if (! $disk->move(
                $temporaryPath,
                $outputPath
            )) {

                $existing = $disk->exists($outputPath)
                    ? $disk->get($outputPath)
                    : null;

                if (
                    ! is_string($existing)
                    || ! $this->isValidOutput($existing)
                ) {

                    throw new MetaApiException(
                        'image_storage_failed',
                        'Gambar hasil konversi gagal dipindahkan.'
                    );

                }
            }

        } finally {

            if ($disk->exists($temporaryPath)) {

                $disk->delete(
                    $temporaryPath
                );

            }
        }

        return $outputPath;
    }

    /**
     * Memvalidasi lokasi gambar pada public disk.
     */
    private function validateSourcePath(
        string $path
    ): void {

        if (
            blank($path)
            || str_contains($path, '..')
            || str_contains($path, '\\')
            || str_starts_with($path, '/')
            || ! preg_match(
                '~^[a-zA-Z0-9/_\-.]+$~',
                $path
            )
        ) {

            throw new MetaApiException(
                'invalid_source_path',
                'Lokasi gambar sumber tidak valid.'
            );

        }
    }

    /**
     * Membatasi penggunaan memori PHP.
     */
    private function assertMemoryAvailable(
        int $width,
        int $height
    ): void {

        $memoryLimit = ini_parse_quantity(
            (string) ini_get('memory_limit')
        );

        if ($memoryLimit === -1) {
            return;
        }

        // Perkiraan konservatif untuk gambar sumber,
        // rotasi, kanvas output, dan encoding.

        $estimated = ($width * $height * 8)
            + (24 * 1024 * 1024);

        if (
            memory_get_usage(true) + $estimated
                > $memoryLimit
        ) {

            throw new MetaApiException(
                'insufficient_image_memory',
                'Resolusi gambar terlalu besar untuk batas memori PHP.'
            );

        }
    }

    /**
     * Menyesuaikan orientasi berdasarkan metadata EXIF.
     */
    private function correctOrientation(
        GdImage $source,
        string $binary
    ): GdImage {

        if (! function_exists(
            'exif_read_data'
        )) {

            return $source;

        }

        $stream = fopen(
            'php://memory',
            'r+'
        );

        if ($stream === false) {
            return $source;
        }

        try {

            fwrite($stream, $binary);

            rewind($stream);

            $exif = @exif_read_data(
                $stream,
                'IFD0',
                true
            );

            $orientation = (int) (
                $exif['IFD0']['Orientation']
                ?? 1
            );

        } finally {

            fclose($stream);

        }

        // Membalik gambar jika diperlukan.

        if (in_array(
            $orientation,
            [2, 5, 7],
            true
        )) {

            imageflip(
                $source,
                IMG_FLIP_HORIZONTAL
            );

        }

        if ($orientation === 4) {

            imageflip(
                $source,
                IMG_FLIP_VERTICAL
            );

        }

        $angle = match ($orientation) {

            3 => 180,

            5, 8 => 90,

            6, 7 => -90,

            default => 0,

        };

        if ($angle === 0) {
            return $source;
        }

        $rotated = imagerotate(
            $source,
            $angle,
            0
        );

        if (! $rotated instanceof GdImage) {

            throw new MetaApiException(
                'image_rotation_failed',
                'Orientasi gambar tidak dapat disesuaikan.'
            );

        }

        return $rotated;
    }

    /**
     * Membuat kanvas JPEG tanpa memotong gambar.
     */
    private function createCanvas(
        GdImage $source
    ): GdImage {

        $sourceWidth = imagesx(
            $source
        );

        $sourceHeight = imagesy(
            $source
        );

        $canvasWidth = self::OUTPUT_WIDTH;

        $canvasHeight = (int) round(
            $sourceHeight
                / $sourceWidth
                * $canvasWidth
        );

        // Membatasi rasio gambar output.

        $canvasHeight = max(
            self::MIN_HEIGHT,
            min(
                self::MAX_HEIGHT,
                $canvasHeight
            )
        );

        $scale = min(
            $canvasWidth / $sourceWidth,
            $canvasHeight / $sourceHeight
        );

        $targetWidth = max(
            1,
            min(
                $canvasWidth,
                (int) round(
                    $sourceWidth * $scale
                )
            )
        );

        $targetHeight = max(
            1,
            min(
                $canvasHeight,
                (int) round(
                    $sourceHeight * $scale
                )
            )
        );

        $offsetX = (int) floor(
            ($canvasWidth - $targetWidth) / 2
        );

        $offsetY = (int) floor(
            ($canvasHeight - $targetHeight) / 2
        );

        $canvas = imagecreatetruecolor(
            $canvasWidth,
            $canvasHeight
        );

        if (! $canvas instanceof GdImage) {

            throw new MetaApiException(
                'canvas_creation_failed',
                'Kanvas gambar gagal dibuat.'
            );

        }

        // Latar putih untuk gambar transparan.

        $white = imagecolorallocate(
            $canvas,
            255,
            255,
            255
        );

        imagefill(
            $canvas,
            0,
            0,
            $white
        );

        imagealphablending(
            $canvas,
            true
        );

        // Menempatkan gambar secara proporsional.

        imagecopyresampled(
            $canvas,
            $source,
            $offsetX,
            $offsetY,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $sourceWidth,
            $sourceHeight
        );

        return $canvas;
    }

    /**
     * Melakukan encoding dan kompresi JPEG.
     */
    private function encodeJpeg(
        GdImage $image
    ): string {

        $qualities = [
            90,
            85,
            80,
            75,
            70,
            60,
        ];

        foreach ($qualities as $quality) {

            ob_start();

            try {

                $success = imagejpeg(
                    $image,
                    null,
                    $quality
                );

                $binary = ob_get_contents();

            } finally {

                ob_end_clean();

            }

            if (
                $success
                && is_string($binary)
                && $this->isValidOutput($binary)
            ) {

                return $binary;

            }
        }

        throw new MetaApiException(
            'image_compression_failed',
            'Gambar JPEG tidak dapat dihasilkan sesuai standar.'
        );
    }

    /**
     * Memastikan hasil konversi memenuhi standar.
     */
    private function isValidOutput(
        string $binary
    ): bool {

        if (
            $binary === ''
            || strlen($binary)
                > self::MAX_OUTPUT_BYTES
        ) {

            return false;

        }

        $information = @getimagesizefromstring(
            $binary
        );

        if ($information === false) {
            return false;
        }

        return ($information['mime'] ?? '')
                === 'image/jpeg'
            && $information[0]
                === self::OUTPUT_WIDTH
            && $information[1]
                >= self::MIN_HEIGHT
            && $information[1]
                <= self::MAX_HEIGHT;
    }
}
