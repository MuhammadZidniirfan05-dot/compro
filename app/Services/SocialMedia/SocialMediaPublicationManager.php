<?php

namespace App\Services\SocialMedia;

use App\Models\ItProject;
use App\Models\News;
use App\Models\ProjectTechnology;
use App\Models\Publication;
use App\Models\SocialMediaAccount;
use App\Models\SocialMediaPublication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SocialMediaPublicationManager
{
    /**
     * Distribusi yang tidak boleh diubah
     * melalui penyimpanan Form biasa.
     */
    private const LOCKED_STATUSES = [
        'publishing',
        'published',
        'uncertain',
        'failed',
    ];

    public function __construct(
        private readonly SocialMediaContentIntegrityService $integrity
    ) {
    }

    /**
     * Mengambil konfigurasi media sosial
     * untuk halaman Edit publikasi.
     */
    public function hydrate(
        News|Publication|ItProject|ProjectTechnology $content
    ): array {

        $state = [
            'social_facebook_enabled' => false,
            'social_instagram_enabled' => false,
            'social_facebook_caption' => null,
            'social_instagram_caption' => null,
            'social_caption_tone' => 'professional',
            'social_caption_provider' => 'Manual',
            'social_allow_external_ai' => false,
            'social_approved' => false,
        ];

        $providers = [];

        $publications = $content
            ->socialMediaPublications()
            ->with('account')
            ->get();

        foreach ($publications as $publication) {

            $platform = $publication
                ->account?->platform;

            if (! in_array(
                $platform,
                ['facebook', 'instagram'],
                true
            )) {
                continue;
            }

            $state["social_{$platform}_enabled"] =
                $publication->status !== 'cancelled';

            $state["social_{$platform}_caption"] =
                $publication->caption;

            $providers[] =
                $publication->caption_source;
        }

        $providers = array_unique($providers);

        if (count($providers) === 1) {

            $state['social_caption_provider'] =
                match (reset($providers)) {
                    'gemini' => 'Gemini AI',
                    'template' => 'Template PHP',
                    default => 'Manual',
                };

        }

        return $state;
    }

    /**
     * Menyimpan distribusi Facebook dan Instagram.
     */
    public function sync(
        News|Publication|ItProject|ProjectTechnology $content,
        array $state,
        User $user
    ): void {

        Gate::forUser($user)->authorize(
            'update',
            $content
        );

        $validated = Validator::make($state, [

            'social_facebook_enabled' => [
                'required',
                'boolean',
            ],

            'social_instagram_enabled' => [
                'required',
                'boolean',
            ],

            'social_facebook_caption' => [
                'nullable',
                'string',
                'max:4000',
            ],

            'social_instagram_caption' => [
                'nullable',
                'string',
                'max:2200',
            ],

            'social_caption_provider' => [
                'nullable',
                'string',
                'max:50',
            ],

            'social_approved' => [
                'required',
                'boolean',
            ],

        ])->validate();

        DB::transaction(
            function () use (
                $content,
                $validated,
                $user
            ): void {

                // Mengunci konten sumber.

                $content = $content
                    ->newQuery()
                    ->whereKey($content->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                Gate::forUser($user)->authorize(
                    'update',
                    $content
                );

                foreach (
                    SocialMediaAccount::PLATFORMS
                    as $platform => $label
                ) {

                    $this->syncPlatform(
                        $content,
                        $platform,
                        $label,
                        $validated,
                        $user
                    );

                }
            }
        );
    }

    /**
     * Menyimpan konfigurasi setiap platform.
     */
    private function syncPlatform(
        News|Publication|ItProject|ProjectTechnology $content,
        string $platform,
        string $label,
        array $state,
        User $user
    ): void {

        $enabled = (bool) (
            $state["social_{$platform}_enabled"]
            ?? false
        );

        $approved = (bool) (
            $state['social_approved']
            ?? false
        );

        $caption = trim(
            (string) (
                $state["social_{$platform}_caption"]
                ?? ''
            )
        );

        // MENGAMBIL AKUN TUJUAN

        $account = SocialMediaAccount::query()
            ->where('platform', $platform)
            ->first();

        if ($account === null && $enabled) {

            $account = SocialMediaAccount::firstOrCreate(
                [
                    'platform' => $platform,
                ],
                [
                    'name' => 'BATANI ' . $label,
                ]
            );

        }

        if ($account === null) {
            return;
        }

        // MENGUNCI DATA DISTRIBUSI

        $publication = $content
            ->socialMediaPublications()
            ->where(
                'social_media_account_id',
                $account->id
            )
            ->lockForUpdate()
            ->first();

        // Jangan menimpa distribusi yang terkunci
        // atau sudah memiliki identitas posting.

        if (
            $publication !== null
            && (
                filled($publication->external_post_id)
                || in_array(
                    $publication->status,
                    self::LOCKED_STATUSES,
                    true
                )
            )
        ) {

            return;

        }

        // MEMBATALKAN PLATFORM YANG TIDAK DIPILIH

        if (! $enabled) {

            if ($publication !== null) {

                $publication->forceFill([

                    'status' => 'cancelled',
                    'approved_by' => null,
                    'approved_at' => null,
                    'content_fingerprint' => null,
                    'external_container_id' => null,
                    'container_fingerprint' => null,
                    'scheduled_at' => null,
                    'queued_at' => null,
                    'processing_started_at' => null,
                    'next_retry_at' => null,

                ])->save();

            }

            return;
        }

        $publication ??=
            new SocialMediaPublication();

        // MENYIMPAN KONDISI SEBELUM PERUBAHAN

        $oldFingerprint =
            $publication->content_fingerprint;

        $oldStatus =
            $publication->status;

        $oldApprovedAt =
            $publication->approved_at;

        $oldApprovedBy =
            $publication->approved_by;

        $oldCaption =
            $publication->caption;

        $publication
            ->account()
            ->associate($account);

        // MENENTUKAN SUMBER CAPTION

        $captionSource = match (
            $state['social_caption_provider']
            ?? 'Manual'
        ) {

            'Gemini AI' => 'gemini',

            'Template PHP' => 'template',

            default => 'manual',

        };

        if (
            $publication->exists
            && $oldCaption === $caption
        ) {

            $captionSource =
                $publication->caption_source;

        }

        // MENYIAPKAN DATA DISTRIBUSI

        $publication->forceFill([

            'caption' =>
                $caption !== '' ? $caption : null,

            'caption_source' =>
                $captionSource,

            'media_path' =>
                $content->getSocialMediaImagePath(),

            'media_type' =>
                'image',

            'source_url' =>
                $this->resolveSourceUrl($content),

        ]);

        // VALIDASI PERSETUJUAN

        if ($approved && $caption === '') {

            throw ValidationException::withMessages([

                "data.social_{$platform}_caption" =>
                    'Caption harus diisi sebelum publikasi disetujui.',

            ]);
        }

        if (
            $approved
            && $platform === 'instagram'
            && blank($publication->media_path)
        ) {

            throw ValidationException::withMessages([

                'data.social_instagram_caption' =>
                    'Publikasi Instagram membutuhkan gambar utama.',

            ]);
        }

        // PEMERIKSAAN INTEGRITAS KONTEN DAN GAMBAR

        $fingerprint = null;

        try {

            $fingerprint = $this->fingerprint(
                $content,
                $publication,
                $account
            );

        } catch (MetaApiException $exception) {

            if ($approved) {

                throw ValidationException::withMessages([

                    "data.social_{$platform}_caption" =>
                        $exception->getMessage(),

                ]);

            }

            // Draft tetap dapat disimpan.
            // Persetujuan lama tidak dipertahankan.

        }

        $sameContent =
            is_string($oldFingerprint)
            && is_string($fingerprint)
            && hash_equals(
                $oldFingerprint,
                $fingerprint
            );

        // VALIDASI STATUS WEBSITE DAN AKUN

        $websiteWillPublish =
            $content->status === 'published';

        $accountReady =
            $account->isConfigured();

        // MEMPERTAHANKAN PERSETUJUAN YANG MASIH VALID

        $preserveApproval =
            $sameContent
            && $oldApprovedAt !== null
            && $oldApprovedBy !== null
            && in_array(
                $oldStatus,
                ['scheduled', 'queued'],
                true
            )
            && $websiteWillPublish
            && $accountReady
            && $caption !== '';

        if ($preserveApproval) {

            $content
                ->socialMediaPublications()
                ->save($publication);

            return;
        }

        // Container lama tidak boleh digunakan
        // untuk konten yang telah berubah.

        $publication->forceFill([

            'external_container_id' => null,

            'container_fingerprint' => null,

        ]);

        // MENETAPKAN KELAYAKAN PENJADWALAN

        $canSchedule =
            $approved
            && $websiteWillPublish
            && $accountReady
            && $caption !== ''
            && $fingerprint !== null
            && filled($publication->source_url);

        if ($canSchedule) {

            $scheduledAt =
                $content->published_at;

            if (
                $scheduledAt === null
                || $scheduledAt->lte(now())
            ) {

                $scheduledAt = now();

            }

            $publication->forceFill([

                'status' => 'scheduled',

                'approved_by' =>
                    $user->id,

                'approved_at' =>
                    now(),

                'content_fingerprint' =>
                    $fingerprint,

                'scheduled_at' =>
                    $scheduledAt,

                'queued_at' => null,

                'processing_started_at' => null,

                'next_retry_at' => null,

                'last_error_code' => null,

                'last_error_message' => null,

            ]);

        } else {

            // Simpan sebagai Draft apabila belum
            // memenuhi persyaratan pengiriman.

            $publication->forceFill([

                'status' => 'draft',

                'approved_by' => null,

                'approved_at' => null,

                'content_fingerprint' =>
                    $fingerprint,

                'scheduled_at' => null,

                'queued_at' => null,

                'processing_started_at' => null,

                'next_retry_at' => null,

                'last_error_code' => null,

                'last_error_message' => null,

            ]);

        }

        // MENYIMPAN RELASI POLYMORPHIC

        $content
            ->socialMediaPublications()
            ->save($publication);
    }

    /**
     * Menghasilkan fingerprint konten.
     *
     * Method tetap tersedia agar kompatibel
     * dengan PublishingMediaService.
     */
    public function fingerprint(
        News|Publication|ItProject|ProjectTechnology $content,
        SocialMediaPublication $publication,
        SocialMediaAccount $account
    ): string {

        return $this->integrity->fingerprint(
            $content,
            $publication,
            $account
        );
    }

    /**
     * Menghasilkan URL detail publikasi.
     */
    private function resolveSourceUrl(
        News|Publication|ItProject|ProjectTechnology $content
    ): ?string {

        if (blank($content->slug)) {

            return null;

        }

        $baseUrl = rtrim(
            (string) config('app.url'),
            '/'
        );

        if (! filter_var(
            $baseUrl,
            FILTER_VALIDATE_URL
        )) {

            return null;

        }

        $scheme = parse_url(
            $baseUrl,
            PHP_URL_SCHEME
        );

        if (! in_array(
            $scheme,
            ['http', 'https'],
            true
        )) {

            return null;

        }

        if (
            parse_url(
                $baseUrl,
                PHP_URL_USER
            ) !== null
            || parse_url(
                $baseUrl,
                PHP_URL_QUERY
            ) !== null
            || parse_url(
                $baseUrl,
                PHP_URL_FRAGMENT
            ) !== null
        ) {

            return null;

        }

        return $baseUrl . '/' . ltrim(
            $content->getSocialMediaSourcePath(),
            '/'
        );
    }
}
