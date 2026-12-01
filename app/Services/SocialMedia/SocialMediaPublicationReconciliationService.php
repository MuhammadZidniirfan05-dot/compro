<?php

namespace App\Services\SocialMedia;

use App\Models\ItProject;
use App\Models\News;
use App\Models\ProjectTechnology;
use App\Models\Publication;
use App\Models\SiteSetting;
use App\Models\SocialMediaAccount;
use App\Models\SocialMediaPublication;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SocialMediaPublicationReconciliationService
{
    /**
     * Model CMS yang didukung.
     */
    private const ALLOWED_MODELS = [
        News::class,
        Publication::class,
        ItProject::class,
        ProjectTechnology::class,
    ];

    /**
     * Maksimal posting terbaru yang diperiksa.
     */
    private const SEARCH_LIMIT = 50;

    public function __construct(
        private readonly MetaApiClient $client
    ) {
    }

    /**
     * Memeriksa kandidat posting tanpa
     * mengubah data distribusi.
     */
    public function preview(
        Model $record,
        string $platform,
        string $postId,
        User $user
    ): array {

        [$publication, $account] =
            $this->getContext(
                $record,
                $platform,
                $user
            );

        $this->validatePostId(
            $platform,
            $postId
        );

        return $this->findCandidate(
            $publication,
            $account,
            $postId
        );
    }

    /**
     * Mengonfirmasi bahwa posting telah terbit.
     *
     * Pemeriksaan API diulang sebelum
     * menyimpan perubahan status.
     */
    public function reconcile(
        Model $record,
        string $platform,
        string $postId,
        User $user
    ): array {

        [$publication, $account] =
            $this->getContext(
                $record,
                $platform,
                $user
            );

        $this->validatePostId(
            $platform,
            $postId
        );

        // Pemeriksaan jaringan dilakukan
        // sebelum membuka transaksi database.

        $candidate = $this->findCandidate(
            $publication,
            $account,
            $postId
        );

        return DB::transaction(
            function () use (
                $record,
                $publication,
                $account,
                $candidate,
                $user
            ): array {

                $this->assertPublishingDisabled();

                // KUNCI 1: KONTEN SUMBER

                $source = $record->newQuery()
                    ->whereKey(
                        $record->getKey()
                    )
                    ->lockForUpdate()
                    ->firstOrFail();

                Gate::forUser($user)->authorize(
                    'update',
                    $source
                );

                Gate::forUser($user)->authorize(
                    'viewAny',
                    SiteSetting::class
                );

                // KUNCI 2: AKUN TUJUAN

                $currentAccount =
                    SocialMediaAccount::query()

                        ->whereKey(
                            $account->getKey()
                        )

                        ->lockForUpdate()

                        ->firstOrFail();

                $this->assertAccountReady(
                    $currentAccount
                );

                if (
                    ! $this->sameAccount(
                        $account,
                        $currentAccount
                    )
                ) {

                    throw new DomainException(
                        'Konfigurasi akun berubah selama pemeriksaan. Lakukan verifikasi kembali.'
                    );

                }

                // KUNCI 3: DISTRIBUSI

                $current = $source
                    ->socialMediaPublications()

                    ->whereKey(
                        $publication->getKey()
                    )

                    ->lockForUpdate()

                    ->firstOrFail();

                $this->assertReconciliationAllowed(
                    $current
                );

                // VALIDASI KONDISI DISTRIBUSI

                if (
                    ! $this->samePublication(
                        $publication,
                        $current
                    )
                ) {

                    throw new DomainException(
                        'Data distribusi berubah selama pemeriksaan.'
                    );

                }

                // MENCEGAH POST ID DIGUNAKAN
                // OLEH DISTRIBUSI LAIN

                $duplicate =
                    SocialMediaPublication::query()

                        ->where(
                            'social_media_account_id',
                            $currentAccount->id
                        )

                        ->where(
                            'external_post_id',
                            $candidate['post_id']
                        )

                        ->where(
                            'id',
                            '!=',
                            $current->id
                        )

                        ->exists();

                if ($duplicate) {

                    throw new DomainException(
                        'Post ID sudah tercatat pada distribusi lain.'
                    );

                }

                // SIMPAN HASIL REKONSILIASI

                $current->forceFill([

                    'status' => 'published',

                    'external_post_id' =>
                        $candidate['post_id'],

                    'external_post_url' =>
                        $candidate['permalink'],

                    'published_at' =>
                        CarbonImmutable::parse(
                            $candidate['published_at']
                        ),

                    'processing_started_at' =>
                        null,

                    'next_retry_at' =>
                        null,

                    'last_error_code' =>
                        null,

                    'last_error_message' =>
                        null,

                ])->save();

                // SIMPAN AUDIT TRAIL

                $current->logs()->create([

                    'platform' =>
                        $currentAccount->platform,

                    'action' => 'verify',

                    'status' => 'success',

                    'attempt_number' =>
                        $current->attempt_count,

                    'external_post_id' =>
                        $candidate['post_id'],

                    'message' =>
                        'Posting dikonfirmasi melalui rekonsiliasi manual oleh administrator ID '
                        . $user->getKey()
                        . '. Tidak dilakukan pengiriman ulang.',

                ]);

                return [

                    'success' => true,

                    'status' => 'published',

                    'post_id' =>
                        $candidate['post_id'],

                    'permalink' =>
                        $candidate['permalink'],

                    'message' =>
                        'Posting telah dikonfirmasi. Status distribusi berhasil diperbarui menjadi Published.',

                ];
            }
        );
    }

    /**
     * Mengambil sumber distribusi dan akun.
     */
    private function getContext(
        Model $record,
        string $platform,
        User $user
    ): array {

        $this->assertPublishingDisabled();

        if (! in_array(
            get_class($record),
            self::ALLOWED_MODELS,
            true
        )) {

            throw new DomainException(
                'Jenis konten tidak didukung.'
            );

        }

        if (! in_array(
            $platform,
            ['facebook', 'instagram'],
            true
        )) {

            throw new DomainException(
                'Platform tidak didukung.'
            );

        }

        $record = $record->newQuery()

            ->whereKey(
                $record->getKey()
            )

            ->firstOrFail();

        // Hanya administrator yang berwenang.

        Gate::forUser($user)->authorize(
            'update',
            $record
        );

        Gate::forUser($user)->authorize(
            'viewAny',
            SiteSetting::class
        );

        $publication = $record
            ->socialMediaPublications()

            ->whereHas(
                'account',
                fn ($query) =>
                    $query->where(
                        'platform',
                        $platform
                    )
            )

            ->first();

        if ($publication === null) {

            throw new DomainException(
                'Distribusi media sosial belum tersedia.'
            );

        }

        $this->assertReconciliationAllowed(
            $publication
        );

        $account = $publication
            ->account()
            ->first();

        if ($account === null) {

            throw new DomainException(
                'Akun tujuan tidak ditemukan.'
            );

        }


        $this->assertAccountReady($account);

        return [
            $publication,
            $account,
        ];
    }

    /**
     * Memastikan publikasi otomatis dinonaktifkan
     * selama proses rekonsiliasi.
     */
    private function assertPublishingDisabled(): void
    {
        if (config(
            'social_media.publishing.enabled',
            false
        )) {

            throw new DomainException(
                'Nonaktifkan publikasi otomatis sebelum melakukan rekonsiliasi.'
            );

        }
    }

    /**
     * Memastikan distribusi memenuhi persyaratan
     * untuk dilakukan rekonsiliasi.
     */
    private function assertReconciliationAllowed(
        SocialMediaPublication $publication
    ): void {

        if ($publication->status !== 'uncertain') {

            throw new DomainException(
                'Rekonsiliasi hanya dapat dilakukan pada distribusi berstatus Perlu Verifikasi.'
            );

        }

        if (filled(
            $publication->external_post_id
        )) {

            throw new DomainException(
                'Distribusi telah memiliki identitas posting.'
            );

        }

        if (
            $publication->attempt_count < 1
            || $publication->last_attempt_at === null
        ) {

            throw new DomainException(
                'Riwayat percobaan pengiriman tidak tersedia.'
            );

        }

        if (blank($publication->caption)) {

            throw new DomainException(
                'Caption distribusi tidak tersedia untuk pemeriksaan.'
            );

        }
    }

    /**
     * Memastikan akun tujuan memenuhi
     * persyaratan pemeriksaan Meta API.
     */
    private function assertAccountReady(
        SocialMediaAccount $account
    ): void {

        if (! in_array(
            $account->platform,
            ['facebook', 'instagram'],
            true
        )) {

            throw new DomainException(
                'Platform akun tidak didukung.'
            );

        }

        if (! $account->isConfigured()) {

            throw new DomainException(
                'Akun tujuan belum siap. Periksa validitas token dan koneksi akun.'
            );

        }

        $expectedAccountId = match (
            $account->platform
        ) {

            'facebook' => config(
                'social_media.meta.facebook.page_id'
            ),

            'instagram' => config(
                'social_media.meta.instagram.account_id'
            ),

        };

        if (
            blank($expectedAccountId)

            || (string) $expectedAccountId
                !== (string) $account->external_account_id

            || ! ctype_digit(
                (string) $account->external_account_id
            )
        ) {

            throw new DomainException(
                'Identitas akun tidak sesuai dengan konfigurasi BATANI.'
            );

        }
    }

    /**
     * Memvalidasi format Post ID.
     *
     * Facebook menggunakan Page Post ID.
     * Instagram menggunakan Media ID.
     */
    private function validatePostId(
        string $platform,
        string $postId
    ): void {

        if (
            blank($postId)
            || strlen($postId) > 100
        ) {

            throw new DomainException(
                'Post ID tidak valid.'
            );

        }

        $valid = match ($platform) {

            'facebook' => preg_match(
                '/^[0-9]+_[0-9]+$/D',
                $postId
            ) === 1,

            'instagram' => preg_match(
                '/^[0-9]+$/D',
                $postId
            ) === 1,

            default => false,

        };

        if (! $valid) {

            throw new DomainException(
                'Format Post ID tidak sesuai dengan platform tujuan.'
            );

        }
    }

    /**
     * Mencari kandidat posting pada akun tujuan.
     *
     * Hanya menggunakan request GET.
     * Tidak melakukan publikasi atau perubahan
     * data pada Meta.
     */
    private function findCandidate(
        SocialMediaPublication $publication,
        SocialMediaAccount $account,
        string $postId
    ): array {

        $this->assertAccountReady($account);

        $this->validatePostId(
            $account->platform,
            $postId
        );

        $accountId = (string)
            $account->external_account_id;

        // Memastikan Page Post ID berasal
        // dari Facebook Page tujuan.

        if (
            $account->platform === 'facebook'
            && ! str_starts_with(
                $postId,
                $accountId . '_'
            )
        ) {

            throw new DomainException(
                'Post ID tidak berasal dari Facebook Page BATANI.'
            );

        }

        // Mengambil posting dari akun
        // yang telah dikonfigurasi.

        $response = match (
            $account->platform
        ) {

            'facebook' =>
                $this->fetchFacebookPosts(
                    $account
                ),

            'instagram' =>
                $this->fetchInstagramPosts(
                    $account
                ),

            default =>
                throw new DomainException(
                    'Platform tidak didukung.'
                ),

        };

        $posts = $response['data'] ?? null;

        if (! is_array($posts)) {

            throw new DomainException(
                'Daftar posting tidak dapat diperoleh dari Meta API.'
            );

        }

        $candidate = null;

        // Mencari Post ID pada daftar posting
        // milik akun yang telah diverifikasi.

        foreach ($posts as $post) {

            if (! is_array($post)) {
                continue;
            }

            if (
                (string) ($post['id'] ?? '')
                === $postId
            ) {

                $candidate = $post;

                break;

            }
        }

        if ($candidate === null) {

            throw new DomainException(
                'Post ID tidak ditemukan dalam daftar posting yang diperiksa. Status distribusi tetap Perlu Verifikasi.'
            );

        }

        return $this->validateCandidate(
            $publication,
            $account,
            $candidate
        );
    }

    /**
     * Mengambil posting Facebook Page.
     */
    private function fetchFacebookPosts(
        SocialMediaAccount $account
    ): array {

        return $this->client->get(

            $account->external_account_id
                . '/published_posts',

            (string) $account->access_token,

            [

                'fields' =>
                    'id,message,created_time,permalink_url',

                'limit' =>
                    self::SEARCH_LIMIT,

            ]

        );
    }

    /**
     * Mengambil media Instagram Business.
     */
    private function fetchInstagramPosts(
        SocialMediaAccount $account
    ): array {

        return $this->client->get(

            $account->external_account_id
                . '/media',

            (string) $account->access_token,

            [

                'fields' =>
                    'id,caption,timestamp,permalink,media_type',

                'limit' =>
                    self::SEARCH_LIMIT,

            ]

        );
    }

    /**
     * Memeriksa kesesuaian kandidat posting
     * dengan distribusi yang tersimpan.
     */
    private function validateCandidate(
        SocialMediaPublication $publication,
        SocialMediaAccount $account,
        array $candidate
    ): array {

        $platform = $account->platform;

        $postId = (string) (
            $candidate['id'] ?? ''
        );

        $this->validatePostId(
            $platform,
            $postId
        );

        // MENGAMBIL CAPTION POSTING

        $remoteCaption = match ($platform) {

            'facebook' =>
                $candidate['message'] ?? null,

            'instagram' =>
                $candidate['caption'] ?? null,

        };

        if (
            ! is_string($remoteCaption)
            || blank($remoteCaption)
        ) {

            throw new DomainException(
                'Caption posting tidak tersedia.'
            );

        }

        // MEMERIKSA KESESUAIAN CAPTION

        $localCaption =
            $this->normalizeCaption(
                (string) $publication->caption
            );

        $remoteCaption =
            $this->normalizeCaption(
                $remoteCaption
            );

        if (
            ! hash_equals(
                hash('sha256', $localCaption),
                hash('sha256', $remoteCaption)
            )
        ) {

            throw new DomainException(
                'Caption posting tidak sesuai dengan caption distribusi yang tersimpan.'
            );

        }

        // MEMERIKSA JENIS MEDIA INSTAGRAM

        if (
            $platform === 'instagram'
            && ($candidate['media_type'] ?? null)
                !== 'IMAGE'
        ) {

            throw new DomainException(
                'Jenis media Instagram tidak sesuai dengan distribusi gambar.'
            );

        }

        // MENGAMBIL WAKTU PUBLIKASI

        $timestamp = match ($platform) {

            'facebook' =>
                $candidate['created_time'] ?? null,

            'instagram' =>
                $candidate['timestamp'] ?? null,

        };

        if (
            ! is_string($timestamp)
            || blank($timestamp)
        ) {

            throw new DomainException(
                'Waktu publikasi tidak dapat diperiksa.'
            );

        }

        // Memastikan waktu menggunakan format
        // tanggal dan waktu yang jelas.

        if (! preg_match(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:?\d{2})$/D',
            $timestamp
        )) {

            throw new DomainException(
                'Format waktu publikasi tidak valid.'
            );

        }

        try {

            $publishedAt = CarbonImmutable::parse(
                $timestamp
            )->utc();

        } catch (\Throwable $exception) {

            throw new DomainException(
                'Format waktu publikasi tidak valid.'
            );

        }

        // MEMERIKSA RENTANG WAKTU PENGIRIMAN

        $this->validatePublicationTime(
            $publication,
            $publishedAt
        );

        // MENGAMBIL PERMALINK

        $permalink = match ($platform) {

            'facebook' =>
                $candidate['permalink_url'] ?? null,

            'instagram' =>
                $candidate['permalink'] ?? null,

        };

        $permalink = $this->validatePermalink(
            $platform,
            is_string($permalink)
                ? $permalink
                : null
        );

        // HASIL PEMERIKSAAN KANDIDAT

        return [

            'success' => true,

            'platform' => $platform,

            'account_id' =>
                (string) $account->external_account_id,

            'account_name' =>
                $account->name,

            'post_id' => $postId,

            'caption' => $remoteCaption,

            'caption_matched' => true,

            'published_at' =>
                $publishedAt->toIso8601String(),

            'publication_time_matched' => true,

            'permalink' => $permalink,

            'message' =>
                'Kandidat posting memenuhi pemeriksaan identitas, caption, dan waktu publikasi. Tinjau posting sebelum mengonfirmasi rekonsiliasi.',

        ];
    }

    /**
     * Memastikan waktu posting berada dalam
     * rentang percobaan pengiriman terakhir.
     */
    private function validatePublicationTime(
        SocialMediaPublication $publication,
        CarbonImmutable $publishedAt
    ): void {

        if ($publication->last_attempt_at === null) {

            throw new DomainException(
                'Waktu percobaan pengiriman tidak tersedia.'
            );

        }

        $attemptedAt = CarbonImmutable::instance(
            $publication->last_attempt_at
        )->utc();

        // Toleransi perbedaan waktu server
        // dan pemrosesan pada platform.

        $minimum = $attemptedAt->subMinutes(2);

        $maximum = $attemptedAt->addMinutes(15);

        if (
            $publishedAt->lt($minimum)
            || $publishedAt->gt($maximum)
        ) {

            throw new DomainException(
                'Waktu posting tidak sesuai dengan rentang percobaan pengiriman.'
            );

        }

        if (
            $publishedAt->gt(
                CarbonImmutable::now('UTC')
                    ->addMinutes(2)
            )
        ) {

            throw new DomainException(
                'Waktu posting berada di masa mendatang.'
            );

        }
    }

    /**
     * Menyesuaikan format akhir baris caption
     * tanpa mengubah substansi teks.
     */
    private function normalizeCaption(
        string $caption
    ): string {

        $caption = str_replace(

            ["\r\n", "\r"],

            "\n",

            $caption

        );

        return trim($caption);
    }

    /**
     * Memastikan permalink berasal dari
     * domain resmi platform tujuan.
     */
    private function validatePermalink(
        string $platform,
        ?string $url
    ): ?string {

        if (blank($url)) {

            return null;

        }

        if (
            strlen($url) > 255

            || ! filter_var(
                $url,
                FILTER_VALIDATE_URL
            )

            || parse_url(
                $url,
                PHP_URL_SCHEME
            ) !== 'https'

            || parse_url(
                $url,
                PHP_URL_USER
            ) !== null

            || parse_url(
                $url,
                PHP_URL_PASS
            ) !== null
        ) {

            throw new DomainException(
                'Permalink posting tidak valid.'
            );

        }

        $host = strtolower(
            (string) parse_url(
                $url,
                PHP_URL_HOST
            )
        );

        $allowedHosts = match ($platform) {

            'facebook' => [

                'facebook.com',

                'www.facebook.com',

                'm.facebook.com',

            ],

            'instagram' => [

                'instagram.com',

                'www.instagram.com',

            ],

            default => [],

        };

        if (! in_array(
            $host,
            $allowedHosts,
            true
        )) {

            throw new DomainException(
                'Permalink tidak berasal dari domain platform tujuan.'
            );

        }

        $port = parse_url(
            $url,
            PHP_URL_PORT
        );

        if (
            $port !== null
            && $port !== 443
        ) {

            throw new DomainException(
                'Port permalink tidak valid.'
            );

        }

        return $url;
    }

    /**
     * Memastikan konfigurasi akun tidak berubah
     * setelah pemeriksaan Meta API.
     */
    private function sameAccount(
        SocialMediaAccount $previous,
        SocialMediaAccount $current
    ): bool {

        return (string) $previous->getKey()
                === (string) $current->getKey()

            && $previous->platform
                === $current->platform

            && (string) $previous->external_account_id
                === (string) $current->external_account_id

            && $previous->getRawOriginal('access_token')
                === $current->getRawOriginal('access_token')

            && $previous->getRawOriginal('connected_at')
                === $current->getRawOriginal('connected_at')

            && $previous->getRawOriginal('token_expires_at')
                === $current->getRawOriginal('token_expires_at')

            && (bool) $previous->is_active
                === (bool) $current->is_active;
    }

    /**
     * Memastikan distribusi tidak berubah
     * selama pemeriksaan posting berlangsung.
     */
    private function samePublication(
        SocialMediaPublication $previous,
        SocialMediaPublication $current
    ): bool {

        $fields = [

            'id',

            'publishable_type',

            'publishable_id',

            'social_media_account_id',

            'status',

            'caption',

            'media_path',

            'media_type',

            'source_url',

            'content_fingerprint',

            'container_fingerprint',

            'external_container_id',

            'external_post_id',

            'approved_by',

            'approved_at',

            'scheduled_at',

            'attempt_count',

            'last_attempt_at',

            'last_error_code',

            'updated_at',

        ];

        foreach ($fields as $field) {

            if (
                $previous->getRawOriginal($field)
                !== $current->getRawOriginal($field)
            ) {

                return false;

            }
        }

        return true;
    }
}
