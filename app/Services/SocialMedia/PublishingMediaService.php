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
    public function __construct(
        private readonly SocialMediaPublicationManager $manager,
        private readonly SocialMediaImageService $images
    ) {
    }

    /**
     * Memastikan distribusi memenuhi
     * persyaratan pengiriman media sosial.
     */
    public function assertReady(
        SocialMediaPublication $publication,
        string $platform
    ): SocialMediaAccount {

        // SAKELAR UTAMA PUBLIKASI

        if (! config(
            'social_media.publishing.enabled'
        )) {

            throw new MetaApiException(
                'publishing_disabled',
                'Publikasi media sosial belum diaktifkan.'
            );

        }

        // VALIDASI STATUS DISTRIBUSI

        if (
            ! $publication->exists
            || $publication->status !== 'publishing'
            || $publication->approved_at === null
            || $publication->approved_by === null
            || filled($publication->external_post_id)
            || $publication->scheduled_at === null
            || $publication->scheduled_at->isFuture()
        ) {

            throw new MetaApiException(
                'publication_not_ready',
                'Distribusi belum memenuhi persyaratan publikasi.'
            );

        }

        // VALIDASI AKUN MEDIA SOSIAL

        $account = $publication
            ->account()
            ->first();

        if (
            $account === null
            || $account->platform !== $platform
            || ! $account->isConfigured()
        ) {

            throw new MetaApiException(
                'account_not_ready',
                'Akun tujuan belum siap digunakan.'
            );

        }

        $expectedAccountId = match ($platform) {

            'facebook' => config(
                'social_media.meta.facebook.page_id'
            ),

            'instagram' => config(
                'social_media.meta.instagram.account_id'
            ),

            default => null,

        };

        if (
            blank($expectedAccountId)
            || (string) $account->external_account_id
                !== (string) $expectedAccountId
        ) {

            throw new MetaApiException(
                'account_mismatch',
                'Identitas akun tujuan tidak sesuai.'
            );

        }

        // VALIDASI SUMBER KONTEN

        $allowedModels = [

            News::class,

            Publication::class,

            ItProject::class,

            ProjectTechnology::class,

        ];

        if (! in_array(
            $publication->publishable_type,
            $allowedModels,
            true
        )) {

            throw new MetaApiException(
                'invalid_content_type',
                'Jenis sumber publikasi tidak didukung.'
            );

        }

        $content = $publication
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

        // VALIDASI PERSETUJUAN KONTEN

        $fingerprint = $this->manager
            ->fingerprint(
                $content,
                $publication,
                $account
            );

        if (
            blank($publication->content_fingerprint)
            || ! hash_equals(
                $publication->content_fingerprint,
                $fingerprint
            )
        ) {

            throw new MetaApiException(
                'approval_outdated',
                'Konten berubah setelah persetujuan.'
            );

        }

        // VALIDASI GAMBAR SUMBER

        if (
            $publication->media_path
                !== $content->getSocialMediaImagePath()
        ) {

            throw new MetaApiException(
                'media_mismatch',
                'Gambar tidak sesuai dengan sumber publikasi.'
            );

        }

        if (
            $platform === 'instagram'
            && blank($publication->media_path)
        ) {

            throw new MetaApiException(
                'instagram_image_required',
                'Publikasi Instagram membutuhkan gambar utama.'
            );

        }

        // VALIDASI URL SUMBER

        $expectedUrl = $this->publicBaseUrl()
            . '/'
            . ltrim(
                $content->getSocialMediaSourcePath(),
                '/'
            );

        if (
            $publication->source_url
                !== $expectedUrl
        ) {

            throw new MetaApiException(
                'source_url_changed',
                'URL publikasi berubah dan harus ditinjau kembali.'
            );

        }

        // VALIDASI CAPTION

        $caption = trim(
            (string) $publication->caption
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

        return $account;
    }

    /**
     * Menghasilkan URL gambar JPEG yang sudah
     * disesuaikan untuk Facebook atau Instagram.
     */
    public function imageUrl(
        SocialMediaPublication $publication,
        string $platform
    ): string {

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

        // Periksa kembali sebelum memproses gambar.

        $this->assertReady(
            $publication,
            $platform
        );

        if ($publication->media_type !== 'image') {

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

        // URL HASIL KONVERSI
        //
        // Gambar asli tetap tersimpan pada CMS.
        // Meta menerima gambar JPEG hasil konversi.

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
     * Memastikan konfigurasi website menggunakan
     * domain HTTPS yang layak untuk akses publik.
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
