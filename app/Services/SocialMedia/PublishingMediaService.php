<?php

namespace App\Services\SocialMedia;

use App\Models\ItProject;
use App\Models\News;
use App\Models\ProjectTechnology;
use App\Models\Publication;
use App\Models\SocialMediaAccount;
use App\Models\SocialMediaPublication;

class PublishingMediaService
{
    private const ALLOWED_MODELS = [

        News::class,

        Publication::class,

        ItProject::class,

        ProjectTechnology::class,

    ];

    public function __construct(
        private readonly SocialMediaPublicationManager $manager,

        private readonly SocialMediaImageService $images,

        private readonly SocialMediaRuntimeSafetyService $safety
    ) {
    }

    /**
     * Memastikan distribusi memenuhi seluruh
     * persyaratan pengiriman media sosial.
     */
    public function assertReady(
        SocialMediaPublication $publication,
        string $platform
    ): SocialMediaAccount {

        // 1. VALIDASI PLATFORM

        if (! in_array(
            $platform,
            ['facebook', 'instagram'],
            true
        )) {

            throw new MetaApiException(
                'unsupported_platform',
                'Platform media sosial tidak didukung.'
            );
        }

        // 2. MASTER PUBLISHING SWITCH

        $this->safety
            ->assertPublishingEnabled();

        // 3. KONDISI DISTRIBUSI TERBARU

        $current = $this->safety
            ->assertCurrentPublication(
                $publication
            );

        // 4. VALIDASI AKUN TUJUAN

        $account = $current
            ->account()
            ->first();

        if ($account === null) {

            throw new MetaApiException(
                'account_not_ready',
                'Akun tujuan tidak ditemukan.'
            );
        }

        $this->safety
            ->assertAccountReady(
                $account,
                $platform
            );

        // 5. VALIDASI MODEL SUMBER

        if (! in_array(
            $current->publishable_type,
            self::ALLOWED_MODELS,
            true
        )) {

            throw new MetaApiException(
                'invalid_content_type',
                'Jenis sumber publikasi tidak didukung.'
            );
        }

        // 6. VALIDASI STATUS WEBSITE

        $content = $current
            ->publishable()
            ->first();

        if (
            $content === null

            || ! $content->isPublishedOnWebsite()
        ) {

            throw new MetaApiException(
                'website_not_published',
                'Konten belum tersedia pada website publik.'
            );
        }

        // 7. VALIDASI PERSETUJUAN ADMINISTRATOR

        $this->safety
            ->assertApprovalReady(
                $current,
                $content
            );

        // 8. VALIDASI INTEGRITAS KONTEN DAN GAMBAR

        $fingerprint = $this->manager
            ->fingerprint(
                $content,
                $current,
                $account
            );

        if (
            blank(
                $current->content_fingerprint
            )

            || ! hash_equals(
                $current->content_fingerprint,
                $fingerprint
            )
        ) {

            throw new MetaApiException(
                'approval_outdated',
                'Konten atau gambar berubah setelah persetujuan.'
            );
        }

        // 9. VALIDASI GAMBAR SUMBER

        if (
            $current->media_path
                !== $content->getSocialMediaImagePath()
        ) {

            throw new MetaApiException(
                'media_mismatch',
                'Gambar tidak sesuai dengan sumber publikasi.'
            );
        }

        if (
            $platform === 'instagram'

            && blank($current->media_path)
        ) {

            throw new MetaApiException(
                'instagram_image_required',
                'Publikasi Instagram membutuhkan gambar utama.'
            );
        }

        // 10. VALIDASI URL SUMBER

        $expectedUrl = $this->publicBaseUrl()

            . '/'

            . ltrim(

                $content->getSocialMediaSourcePath(),

                '/'

            );

        if (
            $current->source_url
                !== $expectedUrl
        ) {

            throw new MetaApiException(
                'source_url_changed',
                'URL publikasi berubah dan harus ditinjau kembali.'
            );
        }

        // 11. VALIDASI CAPTION

        $caption = trim(
            (string) $current->caption
        );

        $maxLength = $platform === 'instagram'
            ? 2200
            : 4000;

        if (
            blank($caption)

            || mb_strlen($caption) > $maxLength
        ) {

            throw new MetaApiException(
                'invalid_caption',
                'Caption kosong atau melebihi batas panjang.'
            );
        }

        // Seluruh pemeriksaan terpenuhi.

        return $account;
    }

    /**
     * Menghasilkan URL gambar JPEG yang telah
     * disesuaikan untuk Facebook atau Instagram.
     */
    public function imageUrl(
        SocialMediaPublication $publication,
        string $platform
    ): string {

        // Periksa kondisi sebelum pengolahan gambar.

        $this->assertReady(
            $publication,
            $platform
        );

        if (
            $publication->media_type !== 'image'
        ) {

            throw new MetaApiException(
                'unsupported_media',
                'Versi awal hanya mendukung publikasi gambar.'
            );
        }

        $sourcePath = (string)
            $publication->media_path;

        if (blank($sourcePath)) {

            throw new MetaApiException(
                'missing_media',
                'Gambar utama publikasi belum tersedia.'
            );
        }

        // KONVERSI OTOMATIS GAMBAR

        $generatedPath = $this->images
            ->prepare(
                $sourcePath
            );

        // Pastikan hasil konversi berada
        // pada direktori yang telah ditentukan.

        if (! preg_match(
            '~^social-media/generated/[a-f0-9]{64}\.jpg$~D',
            $generatedPath
        )) {

            throw new MetaApiException(
                'image_storage_failed',
                'Lokasi gambar hasil konversi tidak valid.'
            );
        }

        // Periksa kembali kesiapan distribusi
        // setelah proses konversi gambar.

        $this->assertReady(
            $publication,
            $platform
        );

        // Menghasilkan URL gambar publik.

        return $this->publicBaseUrl()

            . '/storage/'

            . implode(
                '/',

                array_map(
                    'rawurlencode',

                    explode(
                        '/',
                        $generatedPath
                    )
                )
            );
    }

    /**
     * Memastikan website menggunakan
     * domain HTTPS yang layak diakses publik.
     */
    private function publicBaseUrl(): string
    {
        $url = rtrim(
            (string) config('app.url'),
            '/'
        );

        $host = strtolower(
            (string) parse_url(
                $url,
                PHP_URL_HOST
            )
        );

        if (

            ! filter_var(
                $url,
                FILTER_VALIDATE_URL
            )

            || parse_url(
                $url,
                PHP_URL_SCHEME
            ) !== 'https'

            || blank($host)

            || ! str_contains($host, '.')

            || filter_var(
                $host,
                FILTER_VALIDATE_IP
            )

            || preg_match(
                '/(^localhost$|\.(test|local|localhost|invalid|example|internal)$)/',
                $host
            )

            || parse_url(
                $url,
                PHP_URL_USER
            ) !== null

            || parse_url(
                $url,
                PHP_URL_PASS
            ) !== null

            || parse_url(
                $url,
                PHP_URL_QUERY
            ) !== null

            || parse_url(
                $url,
                PHP_URL_FRAGMENT
            ) !== null
        ) {

            throw new MetaApiException(
                'public_url_required',
                'Publikasi membutuhkan domain HTTPS publik.'
            );
        }

        return $url;
    }
}
