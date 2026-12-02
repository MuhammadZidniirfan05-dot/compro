<?php

namespace App\Services\SocialMedia;

use App\Models\ItProject;
use App\Models\News;
use App\Models\ProjectTechnology;
use App\Models\Publication;
use App\Models\SocialMediaAccount;
use App\Models\SocialMediaPublication;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SocialMediaContentIntegrityService
{
    /**
     * Versi mekanisme pemeriksaan integritas.
     */
    private const VERSION = 'batani-integrity-v2';

    private const MAX_IMAGE_BYTES = 5 * 1024 * 1024;

    /**
     * Menghasilkan fingerprint seluruh sumber publikasi.
     */
    public function fingerprint(
        News|Publication|ItProject|ProjectTechnology $content,
        SocialMediaPublication $publication,
        SocialMediaAccount $account
    ): string {

        $fields = match (true) {

            $content instanceof News => [
                'title',
                'slug',
                'excerpt',
                'content',
                'featured_image',
            ],

            $content instanceof Publication => [
                'title',
                'slug',
                'abstract',
                'content',
                'authors',
                'publisher',
                'publication_date',
                'cover_image',
                'document_path',
            ],

            $content instanceof ItProject => [
                'title',
                'slug',
                'excerpt',
                'description',
                'client',
                'thumbnail',
                'technologies',
                'gallery',
                'project_url',
                'demo_url',
                'started_at',
                'completed_at',
            ],

            $content instanceof ProjectTechnology => [
                'title',
                'slug',
                'excerpt',
                'description',
                'specifications',
                'client',
                'location',
                'thumbnail',
                'technologies',
                'gallery',
                'video_url',
                'project_url',
                'development_status',
                'started_at',
                'completed_at',
            ],

        };

        $source = [];

        foreach ($fields as $field) {

            $source[$field] =
                $content->getRawOriginal($field);

        }

        ksort($source);

        // MEMERIKSA KESESUAIAN GAMBAR

        $imagePath = $content
            ->getSocialMediaImagePath();

        if ($publication->media_path !== $imagePath) {

            throw new MetaApiException(
                'media_mismatch',
                'Gambar distribusi tidak sesuai dengan sumber konten.'
            );

        }

        // HASH ISI BINER GAMBAR

        $imageHash = $this->imageDigest(
            $imagePath
        );

        // DATA YANG MENGIKAT PERSETUJUAN PUBLIKASI

        $payload = [

            'version' => self::VERSION,

            'content_type' =>
                $content->getSocialMediaContentType(),

            'content_id' =>
                $content->getKey(),

            'source' => $source,

            'website_status' =>
                $content->status,

            'website_published_at' =>
                $content->published_at
                    ?->toIso8601String(),

            'caption' =>
                $publication->caption,

            'media_path' =>
                $publication->media_path,

            'media_sha256' =>
                $imageHash,

            'media_type' =>
                $publication->media_type,

            'source_url' =>
                $publication->source_url,

            'platform' =>
                $account->platform,

            'external_account_id' =>
                $account->external_account_id,

        ];

        return hash(
            'sha256',
            json_encode(
                $payload,
                JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_THROW_ON_ERROR
            )
        );
    }

    /**
     * Menghasilkan hash berdasarkan isi file gambar.
     *
     * File dengan nama yang sama tetapi isi berbeda
     * akan menghasilkan hash yang berbeda.
     */
    public function imageDigest(
        ?string $path
    ): ?string {

        if (blank($path)) {

            return null;

        }

        if (
            str_contains($path, '..')
            || str_contains($path, '\\')
            || str_starts_with($path, '/')
            || ! preg_match(
                '~^[a-zA-Z0-9/_\-.]+$~',
                $path
            )
        ) {

            throw new MetaApiException(
                'invalid_source_path',
                'Lokasi gambar publikasi tidak valid.'
            );

        }

        try {

            $disk = Storage::disk('public');

            if (! $disk->exists($path)) {

                throw new MetaApiException(
                    'image_not_found',
                    'Gambar publikasi tidak ditemukan.'
                );

            }

            $size = $disk->size($path);

            if ($size > self::MAX_IMAGE_BYTES) {

                throw new MetaApiException(
                    'source_image_too_large',
                    'Gambar publikasi melebihi 5 MB.'
                );

            }

            $binary = $disk->get($path);

            if (
                ! is_string($binary)
                || $binary === ''
                || strlen($binary)
                    > self::MAX_IMAGE_BYTES
                || strlen($binary) !== $size
            ) {

                throw new MetaApiException(
                    'invalid_image_data',
                    'Data gambar tidak valid atau berubah ketika dibaca.'
                );

            }

            $information = @getimagesizefromstring(
                $binary
            );

            if ($information === false) {

                throw new MetaApiException(
                    'invalid_source_image',
                    'File sumber bukan gambar yang valid.'
                );

            }

            if (! in_array(
                $information['mime'] ?? '',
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

            return hash(
                'sha256',
                $binary
            );

        } catch (MetaApiException $exception) {

            throw $exception;

        } catch (Throwable $exception) {

            throw new MetaApiException(
                'invalid_image_data',
                'Gambar publikasi tidak dapat diperiksa.'
            );

        }
    }
}
