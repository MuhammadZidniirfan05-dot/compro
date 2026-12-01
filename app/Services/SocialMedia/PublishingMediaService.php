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
     * Memeriksa kesiapan distribusi.
     */
    public function assertReady(
        SocialMediaPublication $publication,
        string $platform
    ): SocialMediaAccount {

        // VALIDASI PLATFORM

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

        // RUNTIME SAFETY

        $this->safety->assertPublishingEnabled();

        $current = $this->safety
            ->assertCurrentPublication($publication);

        // VALIDASI AKUN

        $account = $current->account()->first();

        if ($account === null) {
            throw new MetaApiException(
                'account_not_ready',
                'Akun tujuan tidak ditemukan.'
            );
        }

        $this->safety->assertAccountReady(
            $account,
            $platform
        );

        // VALIDASI MODEL SUMBER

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

        $content = $current->publishable()->first();

        if (
            $content === null
            || ! $content->isPublishedOnWebsite()
        ) {
            throw new MetaApiException(
                'website_not_published',
                'Konten belum tersedia pada website.'
            );
        }

        // PEMBATASAN PENGUJIAN LOKAL

        if ($this->localTestEnabled()) {

            $allowedNewsId = config(
                'social_media_safety.local_test_news_id'
            );

            if (
                ! ($content instanceof News)
                || blank($allowedNewsId)
                || (string) $content->getKey()
                    !== (string) $allowedNewsId
            ) {
                throw new MetaApiException(
                    'publication_not_ready',
                    'Mode pengujian hanya mengizinkan berita yang telah ditentukan.'
                );
            }

            if (blank($current->media_path)) {
                throw new MetaApiException(
                    'missing_media',
                    'Pengujian lokal membutuhkan gambar utama.'
                );
            }
        }

        // VALIDASI PERSETUJUAN

        $this->safety->assertApprovalReady(
            $current,
            $content
        );

        // VALIDASI INTEGRITAS

        $fingerprint = $this->manager->fingerprint(
            $content,
            $current,
            $account
        );

        if (
            blank($current->content_fingerprint)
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

        // VALIDASI GAMBAR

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
                'Instagram membutuhkan gambar utama.'
            );
        }

        // VALIDASI URL SUMBER

        $expectedUrl = $this->websiteBaseUrl()
            . '/'
            . ltrim(
                $content->getSocialMediaSourcePath(),
                '/'
            );

        if ($current->source_url !== $expectedUrl) {
            throw new MetaApiException(
                'source_url_changed',
                'URL sumber publikasi berubah.'
            );
        }

        // VALIDASI CAPTION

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

        // Jangan memublikasikan tautan localhost
        // pada caption pengujian eksternal.

        if ($this->localTestEnabled()) {

            $websiteUrl = $this->websiteBaseUrl();

            if (
                str_contains(
                    strtolower($caption),
                    strtolower($websiteUrl)
                )
                || preg_match(
                    '~https?://(?:localhost|127\.0\.0\.1|[a-z0-9.-]+\.test)(?=[:/\s?#]|$)~i',
                    $caption
                )
            ) {
                throw new MetaApiException(
                    'invalid_caption',
                    'Hapus tautan website lokal dari caption pengujian.'
                );
            }
        }

        return $account;
    }

    /**
     * Menghasilkan URL gambar untuk Meta.
     */
    public function imageUrl(
        SocialMediaPublication $publication,
        string $platform
    ): string {

        $this->assertReady(
            $publication,
            $platform
        );

        if ($publication->media_type !== 'image') {
            throw new MetaApiException(
                'unsupported_media',
                'Hanya publikasi gambar yang didukung.'
            );
        }

        $sourcePath = (string) $publication->media_path;

        if (blank($sourcePath)) {
            throw new MetaApiException(
                'missing_media',
                'Gambar utama belum tersedia.'
            );
        }

        // KONVERSI GAMBAR

        $generatedPath = $this->images->prepare(
            $sourcePath
        );

        if (! preg_match(
            '~^social-media/generated/[a-f0-9]{64}\.jpg$~D',
            $generatedPath
        )) {
            throw new MetaApiException(
                'image_storage_failed',
                'Lokasi gambar hasil konversi tidak valid.'
            );
        }

        // VALIDASI GAMBAR KHUSUS PENGUJIAN

        if ($this->localTestEnabled()) {

            $allowedPath = config(
                'social_media_safety.local_test_generated_path'
            );

            if (
                ! is_string($allowedPath)
                || $generatedPath !== $allowedPath
            ) {
                throw new MetaApiException(
                    'media_mismatch',
                    'Gambar tidak sesuai dengan gambar pengujian yang diizinkan.'
                );
            }
        }

        // PERIKSA KEMBALI SETELAH KONVERSI

        $this->assertReady(
            $publication,
            $platform
        );

        // URL MEDIA PUBLIK

        return $this->mediaBaseUrl()

            . '/storage/'

            . implode(
                '/',
                array_map(
                    'rawurlencode',
                    explode('/', $generatedPath)
                )
            );
    }

    /**
     * Mode pengujian hanya boleh digunakan
     * dalam lingkungan lokal.
     */
    private function localTestEnabled(): bool
    {
        $enabled = (bool) config(
            'social_media_safety.local_test_enabled',
            false
        );

        if (
            $enabled
            && ! app()->environment('local')
        ) {
            throw new MetaApiException(
                'publication_not_ready',
                'Mode pengujian tidak diizinkan di luar lingkungan lokal.'
            );
        }

        return $enabled;
    }

    /**
     * URL website sumber konten.
     */
    private function websiteBaseUrl(): string
    {
        $url = rtrim(
            (string) config('app.url'),
            '/'
        );

        // Produksi tetap membutuhkan HTTPS publik.

        if (! $this->localTestEnabled()) {
            return $this->validatePublicHttpsUrl($url);
        }

        // Dalam pengujian lokal,
        // URL sumber tetap menggunakan APP_URL.

        $host = strtolower(
            (string) parse_url(
                $url,
                PHP_URL_HOST
            )
        );

        $localHost = in_array(
            $host,
            ['localhost', '127.0.0.1'],
            true
        ) || str_ends_with($host, '.test');

        if (
            ! filter_var($url, FILTER_VALIDATE_URL)
            || ! $localHost
            || ! in_array(
                parse_url($url, PHP_URL_SCHEME),
                ['http', 'https'],
                true
            )
            || parse_url($url, PHP_URL_USER) !== null
            || parse_url($url, PHP_URL_PASS) !== null
            || parse_url($url, PHP_URL_QUERY) !== null
            || parse_url($url, PHP_URL_FRAGMENT) !== null
        ) {
            throw new MetaApiException(
                'public_url_required',
                'Konfigurasi URL website lokal tidak valid.'
            );
        }

        return $url;
    }

    /**
     * URL publik yang digunakan untuk gambar.
     */
    private function mediaBaseUrl(): string
    {
        if ($this->localTestEnabled()) {

            $url = rtrim(
                (string) config(
                    'social_media_safety.public_media_url'
                ),
                '/'
            );

            // Batasi tunnel pada Cloudflare Quick Tunnel.

            if (! preg_match(
                '~^https://[a-z0-9-]+\.trycloudflare\.com$~D',
                $url
            )) {
                throw new MetaApiException(
                    'public_url_required',
                    'URL Cloudflare Quick Tunnel tidak valid.'
                );
            }

            return $this->validatePublicHttpsUrl(
                $url
            );
        }

        return $this->websiteBaseUrl();
    }

    /**
     * Memvalidasi alamat HTTPS publik.
     */
    private function validatePublicHttpsUrl(
        string $url
    ): string {

        $host = strtolower(
            (string) parse_url(
                $url,
                PHP_URL_HOST
            )
        );

        if (
            ! filter_var($url, FILTER_VALIDATE_URL)

            || parse_url($url, PHP_URL_SCHEME)
                !== 'https'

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

            || parse_url($url, PHP_URL_USER)
                !== null

            || parse_url($url, PHP_URL_PASS)
                !== null

            || parse_url($url, PHP_URL_QUERY)
                !== null

            || parse_url($url, PHP_URL_FRAGMENT)
                !== null
        ) {
            throw new MetaApiException(
                'public_url_required',
                'Publikasi membutuhkan domain HTTPS publik.'
            );
        }

        return $url;
    }
}
