<?php

namespace App\Services\SocialMedia;

use App\Models\ItProject;
use App\Models\News;
use App\Models\ProjectTechnology;
use App\Models\Publication;
use App\Models\SocialMediaPublication;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class SocialMediaPublishingService
{
    private const MAX_CONTAINER_ATTEMPTS = 6;

    private const ALLOWED_MODELS = [
        News::class,
        Publication::class,
        ItProject::class,
        ProjectTechnology::class,
    ];

    public function __construct(
        private readonly FacebookPublishingService $facebook,
        private readonly InstagramPublishingService $instagram
    ) {
    }

    /**
     * Memproses distribusi yang sudah jatuh tempo.
     */
    public function process(int $publicationId): void
    {
        if (! config('social_media.publishing.enabled')) {
            return;
        }

        $publication = $this->claim($publicationId);

        if ($publication === null) {
            return;
        }

        $startedAt = microtime(true);

        try {

            $platform = $publication
                ->account()
                ->firstOrFail()
                ->platform;

            $result = match ($platform) {

                'facebook' =>
                    $this->facebook->publish($publication),

                'instagram' =>
                    $this->publishInstagram($publication),

                default => throw new MetaApiException(
                    'unsupported_platform',
                    'Platform publikasi tidak didukung.'
                ),
            };

            $this->markPublished(
                $publication,
                $result,
                $startedAt
            );

        } catch (MetaApiException $exception) {

            // Hanya pemeriksaan container yang
            // dapat dijadwalkan ulang secara otomatis.
            if (
                $exception->errorCode === 'container_not_ready'
                && ! $exception->uncertain
                && filled($publication->external_container_id)
                && $publication->attempt_count
                    < self::MAX_CONTAINER_ATTEMPTS
            ) {

                $this->rescheduleContainer(
                    $publication,
                    $startedAt
                );

                return;
            }

            $this->markFailure(
                publication: $publication,
                errorCode: $exception->errorCode,
                message: $exception->getMessage(),
                httpStatus: $exception->httpStatus,
                uncertain: $exception->uncertain,
                startedAt: $startedAt
            );

        } catch (Throwable $exception) {

            // Posting mungkin sudah diterima Meta.
            // Jangan langsung melakukan retry.
            $this->markFailure(
                publication: $publication,
                errorCode: 'unexpected_error',
                message:
                    'Proses publikasi terhenti dan membutuhkan verifikasi.',
                httpStatus: null,
                uncertain: true,
                startedAt: $startedAt
            );
        }
    }

    /**
     * Mengunci distribusi sebelum diproses.
     *
     * Urutan penguncian:
     * 1. Konten sumber.
     * 2. Distribusi media sosial.
     */
    private function claim(
        int $publicationId
    ): ?SocialMediaPublication {

        // Membaca identitas sumber terlebih dahulu.
        $reference = SocialMediaPublication::query()
            ->whereKey($publicationId)
            ->first([
                'id',
                'publishable_type',
                'publishable_id',
            ]);

        if ($reference === null) {
            return null;
        }

        return DB::transaction(
            function () use (
                $publicationId,
                $reference
            ): ?SocialMediaPublication {

                if (! config(
                    'social_media.publishing.enabled'
                )) {
                    return null;
                }

                $modelClass =
                    $reference->publishable_type;

                $content = null;

                // Jangan memuat class di luar empat
                // Model CMS yang diizinkan.
                if (in_array(
                    $modelClass,
                    self::ALLOWED_MODELS,
                    true
                )) {

                    // KUNCI 1: KONTEN SUMBER

                    $content = (new $modelClass())
                        ->newQuery()
                        ->whereKey(
                            $reference->publishable_id
                        )
                        ->lockForUpdate()
                        ->first();
                }

                // KUNCI 2: DISTRIBUSI MEDIA SOSIAL

                $publication =
                    SocialMediaPublication::query()
                        ->whereKey($publicationId)
                        ->lockForUpdate()
                        ->first();

                if ($publication === null) {
                    return null;
                }

                // Memastikan referensi tidak berubah
                // selama proses penguncian.
                if (
                    $publication->publishable_type
                        !== $reference->publishable_type

                    || (string) $publication->publishable_id
                        !== (string) $reference->publishable_id
                ) {
                    return null;
                }

                // Memeriksa status terbaru.
                if (
                    $publication->status !== 'scheduled'
                    || $publication->approved_at === null
                    || $publication->approved_by === null
                    || $publication->scheduled_at === null
                    || $publication->scheduled_at->isFuture()
                    || filled($publication->external_post_id)
                ) {
                    return null;
                }

                // Memeriksa waktu retry container.
                if (
                    $publication->next_retry_at !== null
                    && $publication->next_retry_at->isFuture()
                ) {
                    return null;
                }

                // Menangani sumber yang hilang.
                if ($content === null) {

                    $publication->forceFill([
                        'status' => 'failed',

                        'approved_by' => null,

                        'approved_at' => null,

                        'scheduled_at' => null,

                        'next_retry_at' => null,

                        'last_error_code' =>
                            'source_not_found',

                        'last_error_message' =>
                            'Sumber publikasi tidak tersedia.',
                    ])->save();

                    $publication->logs()->create([
                        'platform' =>
                            $publication->account?->platform
                            ?? 'unknown',

                        'action' => 'verify',

                        'status' => 'failed',

                        'attempt_number' =>
                            $publication->attempt_count,

                        'error_code' =>
                            'source_not_found',

                        'message' =>
                            'Distribusi dihentikan karena sumber konten tidak ditemukan.',
                    ]);

                    return null;
                }

                // Memastikan akun masih aktif.
                if (! $publication->account()
                    ->where('is_active', true)
                    ->exists()
                ) {
                    return null;
                }

                // Mencegah dua platform mengirim
                // konten yang sama secara bersamaan.
                $otherPublishing = $content
                    ->socialMediaPublications()

                    ->where(
                        'id',
                        '!=',
                        $publication->id
                    )

                    ->where(
                        'status',
                        'publishing'
                    )

                    ->lockForUpdate()

                    ->first(['id']);

                if ($otherPublishing !== null) {
                    return null;
                }

                // Container lama tidak digunakan
                // jika fingerprint berubah.
                if (
                    filled($publication->external_container_id)

                    && $publication->container_fingerprint
                        !== $publication->content_fingerprint
                ) {

                    $publication->forceFill([
                        'external_container_id' => null,

                        'container_fingerprint' => null,
                    ]);
                }

                // Menandai distribusi sebagai
                // sedang diproses.
                $publication->forceFill([

                    'status' => 'publishing',

                    'queued_at' => now(),

                    'processing_started_at' => now(),

                    'last_attempt_at' => now(),

                    'attempt_count' =>
                        $publication->attempt_count + 1,

                    'next_retry_at' => null,

                    'last_error_code' => null,

                    'last_error_message' => null,

                ])->save();

                return $publication;
            }
        );
    }

    /**
     * Membuat dan memublikasikan container Instagram.
     */
    private function publishInstagram(
        SocialMediaPublication $publication
    ): array {

        if (blank(
            $publication->external_container_id
        )) {

            $containerId = $this->instagram
                ->createContainer($publication);

            // Simpan container sebelum media_publish.
            $stored = $this->updateOwnedPublication(
                $publication,
                [
                    'external_container_id' =>
                        $containerId,

                    'container_fingerprint' =>
                        $publication->content_fingerprint,
                ]
            );

            if (! $stored) {

                throw new RuntimeException(
                    'Status distribusi telah berubah.'
                );

            }

            $publication->refresh();
        }

        return $this->instagram
            ->publish($publication);
    }

    /**
     * Mencatat keberhasilan publikasi.
     */
    private function markPublished(
        SocialMediaPublication $publication,
        array $result,
        float $startedAt
    ): void {

        if (blank(
            $result['external_post_id'] ?? null
        )) {

            throw new MetaApiException(
                'missing_post_id',
                'Identitas posting belum tersedia.',
                null,
                true
            );
        }

        $updated = $this->updateOwnedPublication(
            $publication,
            [
                'status' => 'published',

                'external_post_id' =>
                    $result['external_post_id'],

                'external_post_url' =>
                    $result['external_post_url'] ?? null,

                'published_at' => now(),

                'processing_started_at' => null,

                'next_retry_at' => null,

                'last_error_code' => null,

                'last_error_message' => null,
            ],
            [
                'action' => 'publish',

                'status' => 'success',

                'external_post_id' =>
                    $result['external_post_id'],

                'message' =>
                    'Publikasi berhasil diterbitkan.',

                'duration_ms' =>
                    $this->duration($startedAt),
            ]
        );

        if (! $updated) {

            throw new RuntimeException(
                'Hasil publikasi belum dapat disimpan.'
            );

        }
    }

    /**
     * Menjadwalkan pemeriksaan ulang container.
     */
    private function rescheduleContainer(
        SocialMediaPublication $publication,
        float $startedAt
    ): void {

        $this->updateOwnedPublication(
            $publication,
            [
                'status' => 'scheduled',

                'processing_started_at' => null,

                'next_retry_at' =>
                    now()->addMinute(),

                'last_error_code' =>
                    'container_not_ready',

                'last_error_message' =>
                    'Media Instagram masih diproses.',
            ],
            [
                'action' => 'verify',

                'status' => 'pending',

                'message' =>
                    'Container akan diperiksa kembali.',

                'duration_ms' =>
                    $this->duration($startedAt),
            ]
        );
    }

    /**
     * Mencatat kegagalan pengiriman.
     */
    private function markFailure(
        SocialMediaPublication $publication,
        string $errorCode,
        string $message,
        ?int $httpStatus,
        bool $uncertain,
        float $startedAt
    ): void {

        $status = $uncertain
            ? 'uncertain'
            : 'failed';

        $errorCode = mb_substr(
            $errorCode,
            0,
            100
        );

        $message = mb_substr(
            $message,
            0,
            500
        );

        $this->updateOwnedPublication(
            $publication,
            [
                'status' => $status,

                'processing_started_at' => null,

                'next_retry_at' => null,

                'last_error_code' =>
                    $errorCode,

                'last_error_message' =>
                    $message,
            ],
            [
                'action' => 'publish',

                'status' => $status,

                'http_status' => $httpStatus,

                'error_code' => $errorCode,

                'message' => $message,

                'duration_ms' =>
                    $this->duration($startedAt),
            ]
        );
    }

    /**
     * Memperbarui distribusi yang sebelumnya
     * dikunci oleh proses ini.
     */
    private function updateOwnedPublication(
        SocialMediaPublication $publication,
        array $attributes,
        ?array $log = null
    ): bool {

        return DB::transaction(
            function () use (
                $publication,
                $attributes,
                $log
            ): bool {

                $current =
                    SocialMediaPublication::query()
                        ->whereKey(
                            $publication->getKey()
                        )
                        ->lockForUpdate()
                        ->first();

                // Pastikan proses masih memiliki
                // hak atas percobaan pengiriman.
                if (
                    $current === null

                    || $current->status !== 'publishing'

                    || $current->attempt_count
                        !== $publication->attempt_count
                ) {
                    return false;
                }

                $current->forceFill(
                    $attributes
                )->save();

                // Status dan riwayat disimpan
                // dalam transaksi yang sama.
                if ($log !== null) {

                    $current->logs()->create(
                        array_merge(
                            $log,
                            [
                                'platform' =>
                                    $current->account?->platform
                                    ?? 'unknown',

                                'attempt_number' =>
                                    $current->attempt_count,
                            ]
                        )
                    );
                }

                return true;
            }
        );
    }

    /**
     * Memulihkan distribusi ketika worker
     * berhenti secara tiba-tiba.
     */
    public function recoverInterrupted(): int
    {
        $cutoff = now()->subMinutes(15);

        $recovered = 0;

        SocialMediaPublication::query()

            ->where('status', 'publishing')

            ->where(
                'processing_started_at',
                '<=',
                $cutoff
            )

            ->chunkById(
                50,
                function ($publications) use (
                    $cutoff,
                    &$recovered
                ): void {

                    foreach (
                        $publications as $publication
                    ) {

                        $changed = DB::transaction(
                            function () use (
                                $publication,
                                $cutoff
                            ): bool {

                                $current =
                                    SocialMediaPublication::query()
                                        ->whereKey(
                                            $publication->id
                                        )
                                        ->lockForUpdate()
                                        ->first();

                                if (
                                    $current === null

                                    || $current->status !== 'publishing'

                                    || $current->processing_started_at === null

                                    || $current->processing_started_at
                                        ->gt($cutoff)
                                ) {
                                    return false;
                                }

                                $current->forceFill([
                                    'status' =>
                                        'uncertain',

                                    'processing_started_at' =>
                                        null,

                                    'next_retry_at' =>
                                        null,

                                    'last_error_code' =>
                                        'worker_interrupted',

                                    'last_error_message' =>
                                        'Worker terhenti. Verifikasi posting pada platform tujuan.',
                                ])->save();

                                $current->logs()->create([
                                    'platform' =>
                                        $current->account?->platform
                                        ?? 'unknown',

                                    'action' =>
                                        'verify',

                                    'status' =>
                                        'uncertain',

                                    'attempt_number' =>
                                        $current->attempt_count,

                                    'error_code' =>
                                        'worker_interrupted',

                                    'message' =>
                                        'Distribusi membutuhkan verifikasi manual.',
                                ]);

                                return true;
                            }
                        );

                        if ($changed) {
                            $recovered++;
                        }
                    }
                }
            );

        return $recovered;
    }

    /**
     * Menghitung durasi proses dalam milidetik.
     */
    private function duration(
        float $startedAt
    ): int {

        return (int) round(
            (microtime(true) - $startedAt) * 1000
        );
    }
}
