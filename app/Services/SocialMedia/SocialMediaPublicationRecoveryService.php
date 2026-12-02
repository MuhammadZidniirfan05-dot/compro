<?php

namespace App\Services\SocialMedia;

use App\Models\ItProject;
use App\Models\News;
use App\Models\ProjectTechnology;
use App\Models\Publication;
use App\Models\SocialMediaAccount;
use App\Models\SocialMediaPublication;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SocialMediaPublicationRecoveryService
{
    /**
     * Jenis konten yang didukung.
     */
    private const ALLOWED_MODELS = [
        News::class,
        Publication::class,
        ItProject::class,
        ProjectTechnology::class,
    ];

    /**
     * Kegagalan yang diketahui terjadi sebelum
     * pengiriman posting ke platform.
     */
    private const SAFE_RETRY_ERRORS = [
        'publishing_disabled',
        'account_not_ready',
        'account_mismatch',
        'website_not_published',
        'approval_outdated',
        'media_mismatch',
        'source_url_changed',
        'public_url_required',
        'invalid_caption',
        'instagram_image_required',
        'missing_media',
        'unsupported_media',
        'invalid_source_path',
        'image_not_found',
        'source_image_too_large',
        'invalid_image_data',
        'invalid_source_image',
        'unsupported_image_format',
        'invalid_image_dimensions',
        'gd_not_available',
        'insufficient_image_memory',
        'image_decode_failed',
        'image_rotation_failed',
        'canvas_creation_failed',
        'image_compression_failed',
        'image_storage_failed',
    ];

    /**
     * Mengambil informasi distribusi dan riwayat.
     */
    public function history(
        Model $record,
        string $platform,
        User $user
    ): array {

        $this->validateModel($record);
        $this->validatePlatform($platform);

        $record = $record->newQuery()
            ->whereKey($record->getKey())
            ->firstOrFail();

        Gate::forUser($user)->authorize(
            'view',
            $record
        );

        $publication = $record
            ->socialMediaPublications()
            ->whereHas(
                'account',
                fn ($query) =>
                    $query->where('platform', $platform)
            )
            ->with([
                'account:id,platform,name,external_account_id,username',
            ])
            ->first();

        $label = SocialMediaAccount::PLATFORMS[$platform];

        if ($publication === null) {

            return [
                'title' => $record->title,
                'platform' => $label,
                'configured' => false,
                'logs' => [],
            ];

        }

        $logs = $publication->logs()
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(
                fn ($log): array => [

                    'action' =>
                        $log->getActionLabel(),

                    'status' =>
                        $log->getStatusLabel(),

                    'attempt_number' =>
                        $log->attempt_number,

                    'http_status' =>
                        $log->http_status,

                    'error_code' =>
                        $log->error_code,

                    'message' =>
                        $log->message,

                    'duration_ms' =>
                        $log->duration_ms,

                    'created_at' =>
                        $log->created_at
                            ?->format('d/m/Y H:i:s'),

                ]
            )
            ->all();

        return [

            'title' => $record->title,

            'platform' => $label,

            'configured' => true,

            'account_name' =>
                $publication->account?->name,

            'account_url' =>
                $this->accountUrl(
                    $publication->account
                ),

            'status' => $publication->status,

            'status_label' =>
                $publication->getStatusLabel(),

            'caption' =>
                $publication->caption,

            'caption_source' =>
                SocialMediaPublication::CAPTION_SOURCES[
                    $publication->caption_source
                ] ?? 'Tidak diketahui',

            'attempt_count' =>
                $publication->attempt_count,

            'approved_at' =>
                $publication->approved_at
                    ?->format('d/m/Y H:i'),

            'scheduled_at' =>
                $publication->scheduled_at
                    ?->format('d/m/Y H:i'),

            'published_at' =>
                $publication->published_at
                    ?->format('d/m/Y H:i'),

            'last_attempt_at' =>
                $publication->last_attempt_at
                    ?->format('d/m/Y H:i'),

            'external_post_id' =>
                $publication->external_post_id,

            'external_container_id' =>
                $publication->external_container_id,

            'external_post_url' =>
                $this->safePostUrl(
                    $publication->external_post_url
                ),

            'last_error_code' =>
                $publication->last_error_code,

            'last_error_message' =>
                $publication->last_error_message,

            'can_retry' =>
                $this->canPrepareRetry(
                    $publication
                ),

            'logs' => $logs,

        ];
    }

    /**
     * Mengelola distribusi tanpa melakukan
     * request ke Meta API.
     */
    public function manage(
        Model $record,
        string $platform,
        string $operation,
        User $user
    ): string {

        $this->validateModel($record);
        $this->validatePlatform($platform);

        Gate::forUser($user)->authorize(
            'update',
            $record
        );

        if (! in_array(
            $operation,
            ['prepare_retry', 'cancel'],
            true
        )) {

            throw new DomainException(
                'Tindakan distribusi tidak didukung.'
            );

        }

        return DB::transaction(
            function () use (
                $record,
                $platform,
                $operation,
                $user
            ): string {

                // Urutan penguncian mengikuti
                // SocialMediaPublicationManager.

                $source = $record->newQuery()
                    ->whereKey($record->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                Gate::forUser($user)->authorize(
                    'update',
                    $source
                );

                $publication = $source
                    ->socialMediaPublications()
                    ->whereHas(
                        'account',
                        fn ($query) =>
                            $query->where(
                                'platform',
                                $platform
                            )
                    )
                    ->lockForUpdate()
                    ->first();

                if ($publication === null) {

                    throw new DomainException(
                        'Distribusi belum dikonfigurasi.'
                    );

                }

                if (
                    filled($publication->external_post_id)
                    || in_array(
                        $publication->status,
                        [
                            'published',
                            'publishing',
                            'uncertain',
                        ],
                        true
                    )
                ) {

                    throw new DomainException(
                        'Distribusi tidak boleh diubah sebelum hasil pengiriman dipastikan.'
                    );

                }

                if ($operation === 'prepare_retry') {

                    return $this->prepareRetry(
                        $publication,
                        $platform,
                        $user
                    );

                }

                return $this->cancel(
                    $publication,
                    $platform,
                    $user
                );
            }
        );
    }

    /**
     * Memeriksa apakah kegagalan aman disiapkan ulang.
     */
    private function canPrepareRetry(
        SocialMediaPublication $publication
    ): bool {

        return $publication->status === 'failed'
            && blank($publication->external_post_id)
            && blank($publication->external_container_id)
            && in_array(
                $publication->last_error_code,
                self::SAFE_RETRY_ERRORS,
                true
            );
    }

    /**
     * Mengembalikan distribusi gagal menjadi Draft.
     */
    private function prepareRetry(
        SocialMediaPublication $publication,
        string $platform,
        User $user
    ): string {

        if (! $this->canPrepareRetry($publication)) {

            throw new DomainException(
                'Kegagalan ini belum dapat dinyatakan aman untuk pengiriman ulang. Lakukan verifikasi terlebih dahulu.'
            );

        }

        $previousError =
            $publication->last_error_code;

        $publication->forceFill([

            'status' => 'draft',

            'approved_by' => null,

            'approved_at' => null,

            'content_fingerprint' => null,

            'scheduled_at' => null,

            'queued_at' => null,

            'processing_started_at' => null,

            'next_retry_at' => null,

            'container_fingerprint' => null,

            'last_error_code' => null,

            'last_error_message' => null,

        ])->save();

        $publication->logs()->create([

            'platform' => $platform,

            'action' => 'retry',

            'status' => 'success',

            'attempt_number' =>
                $publication->attempt_count,

            'error_code' => $previousError,

            'message' =>
                'Distribusi dikembalikan ke Draft untuk peninjauan ulang oleh administrator ID '
                . $user->getKey()
                . '. Belum ada pengiriman ulang.',

        ]);

        return 'Distribusi kembali menjadi Draft. Buka halaman Edit, perbaiki penyebab kegagalan, tinjau caption, dan berikan persetujuan ulang.';
    }

    /**
     * Membatalkan distribusi yang belum dikirim.
     */
    private function cancel(
        SocialMediaPublication $publication,
        string $platform,
        User $user
    ): string {

        if (! in_array(
            $publication->status,
            [
                'draft',
                'scheduled',
                'queued',
            ],
            true
        )) {

            throw new DomainException(
                'Distribusi tidak dapat dibatalkan pada status saat ini.'
            );

        }

        $publication->forceFill([

            'status' => 'cancelled',

            'approved_by' => null,

            'approved_at' => null,

            'content_fingerprint' => null,

            'scheduled_at' => null,

            'queued_at' => null,

            'processing_started_at' => null,

            'next_retry_at' => null,

            'last_error_code' => null,

            'last_error_message' => null,

        ])->save();

        $publication->logs()->create([

            'platform' => $platform,

            'action' => 'cancel',

            'status' => 'success',

            'attempt_number' =>
                $publication->attempt_count,

            'message' =>
                'Distribusi dibatalkan oleh administrator ID '
                . $user->getKey()
                . '.',

        ]);

        return 'Distribusi dibatalkan. Konten website dan posting pada platform lain tidak berubah.';
    }

    /**
     * Membatasi sumber pada empat Model CMS.
     */
    private function validateModel(
        Model $record
    ): void {

        if (! in_array(
            get_class($record),
            self::ALLOWED_MODELS,
            true
        )) {

            throw new DomainException(
                'Jenis konten tidak didukung.'
            );

        }
    }

    /**
     * Memvalidasi platform media sosial.
     */
    private function validatePlatform(
        string $platform
    ): void {

        if (! array_key_exists(
            $platform,
            SocialMediaAccount::PLATFORMS
        )) {

            throw new DomainException(
                'Platform tidak didukung.'
            );

        }
    }

    /**
     * Membuat tautan profil resmi.
     */
    private function accountUrl(
        ?SocialMediaAccount $account
    ): ?string {

        if ($account === null) {
            return null;
        }

        if (
            $account->platform === 'facebook'
            && ctype_digit(
                (string) $account->external_account_id
            )
        ) {

            return 'https://www.facebook.com/'
                . $account->external_account_id;

        }

        if (
            $account->platform === 'instagram'
            && preg_match(
                '/^[a-zA-Z0-9._]{1,30}$/',
                (string) $account->username
            )
        ) {

            return 'https://www.instagram.com/'
                . $account->username
                . '/';

        }

        return null;
    }

    /**
     * Memastikan tautan posting menggunakan
     * domain resmi Facebook atau Instagram.
     */
    private function safePostUrl(
        ?string $url
    ): ?string {

        if (
            blank($url)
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
        ) {

            return null;

        }

        $host = strtolower(
            (string) parse_url(
                $url,
                PHP_URL_HOST
            )
        );

        return in_array(
            $host,
            [
                'facebook.com',
                'www.facebook.com',
                'instagram.com',
                'www.instagram.com',
            ],
            true
        ) ? $url : null;
    }
}
