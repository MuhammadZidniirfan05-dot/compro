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
     * Status distribusi yang tidak boleh
     * diubah melalui penyimpanan Form biasa.
     */
    private const LOCKED_STATUSES = [
        'publishing',
        'published',
        'uncertain',
        'failed',
    ];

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

            $platform = $publication->account?->platform;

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
     * Menyimpan konfigurasi distribusi
     * Facebook dan Instagram.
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

                // Mengunci konten sumber selama sinkronisasi.

                $content = $content
                    ->newQuery()
                    ->whereKey($content->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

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
     * Menyimpan distribusi per platform.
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

        // Mengambil akun tujuan.

        $account = SocialMediaAccount::query()
            ->where('platform', $platform)
            ->first();

        // Membuat konfigurasi awal jika diperlukan.
        // Akun baru belum aktif dan belum memiliki token.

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

        // Mengambil distribusi yang sudah tersedia.

        $publication = $content
            ->socialMediaPublications()
            ->where(
                'social_media_account_id',
                $account->id
            )
            ->lockForUpdate()
            ->first();

        // Jangan menimpa posting yang sedang dikirim,
        // sudah terbit, gagal, atau perlu verifikasi.

        if (
            $publication !== null
            && in_array(
                $publication->status,
                self::LOCKED_STATUSES,
                true
            )
        ) {
            return;
        }

        // Membatalkan platform yang tidak dipilih.

        if (! $enabled) {

            if ($publication !== null) {

                $publication->forceFill([

                    'status' => 'cancelled',

                    'approved_by' => null,

                    'approved_at' => null,

                    'scheduled_at' => null,

                    'queued_at' => null,

                    'next_retry_at' => null,

                    'content_fingerprint' => null,

                ])->save();

            }

            return;
        }

        $publication ??= new SocialMediaPublication();

        $oldFingerprint =
            $publication->content_fingerprint;

        $oldStatus =
            $publication->status;

        $oldApprovedAt =
            $publication->approved_at;

        $oldCaption =
            $publication->caption;

        // Menghubungkan akun tujuan.

        $publication->account()->associate(
            $account
        );

        // Menentukan sumber caption.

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

        // Menyiapkan data media sosial.

        $publication->forceFill([

            'caption' => $caption !== ''
                ? $caption
                : null,

            'caption_source' => $captionSource,

            'media_path' =>
                $content->getSocialMediaImagePath(),

            'media_type' => 'image',

            'source_url' =>
                $this->resolveSourceUrl($content),

        ]);

        // Menghitung sidik jari sumber konten.

        $fingerprint = $this->fingerprint(
            $content,
            $publication,
            $account
        );

        $sameContent = is_string($oldFingerprint)
            && hash_equals(
                $oldFingerprint,
                $fingerprint
            );

        // Website Published mencakup publikasi
        // langsung maupun publikasi terjadwal.

        $websiteWillPublish =
            $content->status === 'published';

        $accountReady =
            $account->isConfigured();

        // Validasi persetujuan caption.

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

        // Mempertahankan persetujuan sebelumnya
        // jika konten dan konfigurasi tidak berubah.

        $preserveApproval = $sameContent
            && $oldApprovedAt !== null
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

        // Menetapkan ulang persetujuan ketika
        // isi konten atau caption berubah.

        $canSchedule = $approved
            && $websiteWillPublish
            && $accountReady
            && $caption !== '';

        if ($canSchedule) {

            $scheduledAt = $content->published_at;

            if (
                $scheduledAt === null
                || $scheduledAt->lte(now())
            ) {

                $scheduledAt = now();

            }

            $publication->forceFill([

                'status' => 'scheduled',

                'approved_by' => $user->id,

                'approved_at' => now(),

                'content_fingerprint' => $fingerprint,

                'scheduled_at' => $scheduledAt,

                'queued_at' => null,

                'processing_started_at' => null,

                'next_retry_at' => null,

                'last_error_code' => null,

                'last_error_message' => null,

            ]);

        } else {

            // Simpan caption sebagai draft jika
            // belum memenuhi syarat pengiriman.

            $publication->forceFill([

                'status' => 'draft',

                'approved_by' => null,

                'approved_at' => null,

                'content_fingerprint' => $fingerprint,

                'scheduled_at' => null,

                'queued_at' => null,

                'processing_started_at' => null,

                'next_retry_at' => null,

            ]);

        }

        // Menyimpan relasi polymorphic secara otomatis.

        $content
            ->socialMediaPublications()
            ->save($publication);
    }

    /**
     * Menghasilkan sidik jari sumber konten,
     * caption, media, dan akun tujuan.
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
            ],

        };

        $source = [];

        foreach ($fields as $field) {

            $source[$field] =
                $content->getRawOriginal($field);

        }

        $payload = [

            'content_type' =>
                $content->getSocialMediaContentType(),

            'content_id' =>
                $content->getKey(),

            'source' => $source,

            'website_status' =>
                $content->status,

            'website_published_at' =>
                $content->published_at?->toIso8601String(),

            'caption' =>
                $publication->caption,

            'media_path' =>
                $publication->media_path,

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
     * Menghasilkan URL detail konten dari
     * konfigurasi resmi aplikasi.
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

        return $baseUrl . '/' . ltrim(
            $content->getSocialMediaSourcePath(),
            '/'
        );
    }
}
