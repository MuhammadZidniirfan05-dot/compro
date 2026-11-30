<?php

namespace App\Services\SocialMedia;

use App\Models\SocialMediaPublication;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class SocialMediaPublishingService
{
    private const MAX_CONTAINER_ATTEMPTS = 6;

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

        $publication = $this->claim(
            $publicationId
        );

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

                'facebook' => $this->facebook
                    ->publish($publication),

                'instagram' => $this->publishInstagram(
                    $publication
                ),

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

            // Container Instagram belum selesai diproses.
            // Jadwalkan pemeriksaan kembali.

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

            // Kesalahan yang tidak diketahui dapat terjadi
            // setelah platform menerima request.
            //
            // Jangan langsung mencoba pengiriman ulang.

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
     */
    private function claim(
        int $publicationId
    ): ?SocialMediaPublication {

        return DB::transaction(
            function () use (
                $publicationId
            ): ?SocialMediaPublication {

                if (! config(
                    'social_media.publishing.enabled'
                )) {

                    return null;

                }

                $publication = SocialMediaPublication::query()

                    ->whereKey($publicationId)

                    ->lockForUpdate()

                    ->first();

                if ($publication === null) {

                    return null;

                }

                // VALIDASI STATUS DISTRIBUSI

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

                // VALIDASI JADWAL PEMERIKSAAN ULANG

                if (
                    $publication->next_retry_at !== null
                    && $publication->next_retry_at->isFuture()
                ) {

                    return null;

                }

                // VALIDASI AKUN TUJUAN

                if (! $publication->account()
                    ->where('is_active', true)
                    ->exists()
                ) {

                    return null;

                }

                // Container lama tidak boleh digunakan
                // jika caption atau konten telah berubah.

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

                // Kunci distribusi melalui status publishing.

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
     * Membuat dan memublikasikan
     * media container Instagram.
     */
    private function publishInstagram(
        SocialMediaPublication $publication
    ): array {

        if (blank(
            $publication->external_container_id
        )) {

            $containerId = $this->instagram
                ->createContainer(
                    $publication
                );

            // Simpan Container ID sebelum publikasi.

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

        // Instagram Publishing Service
        // memeriksa status container.

        return $this->instagram
            ->publish(
                $publication
            );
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
     * Menjadwalkan pemeriksaan ulang
     * media container Instagram.
     *
     * Tidak membuat posting baru.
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

        $this->updateOwnedPublication(
            $publication,
            [

                'status' => $status,

                'processing_started_at' => null,

                'next_retry_at' => null,

                'last_error_code' =>
                    mb_substr(
                        $errorCode,
                        0,
                        100
                    ),

                'last_error_message' =>
                    mb_substr(
                        $message,
                        0,
                        500
                    ),

            ],
            [

                'action' => 'publish',

                'status' => $status,

                'http_status' => $httpStatus,

                'error_code' =>
                    mb_substr(
                        $errorCode,
                        0,
                        100
                    ),

                'message' =>
                    mb_substr(
                        $message,
                        0,
                        500
                    ),

                'duration_ms' =>
                    $this->duration($startedAt),

            ]
        );
    }

    /**
     * Memperbarui distribusi yang sebelumnya
     * telah dikunci oleh proses ini.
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

                $current = SocialMediaPublication::query()

                    ->whereKey(
                        $publication->getKey()
                    )

                    ->lockForUpdate()

                    ->first();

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

                // Penyimpanan status dan log dilakukan
                // dalam transaksi database yang sama.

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
     * Memulihkan status distribusi ketika
     * worker berhenti secara tiba-tiba.
     *
     * Distribusi tidak langsung dikirim ulang.
     */
    public function recoverInterrupted(): int
    {
        $cutoff = now()->subMinutes(15);

        $recovered = 0;

        SocialMediaPublication::query()

            ->where(
                'status',
                'publishing'
            )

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

                    foreach ($publications as $publication) {

                        $changed = DB::transaction(
                            function () use (
                                $publication,
                                $cutoff
                            ): bool {

                                $current = SocialMediaPublication::query()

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

                                    'status' => 'uncertain',

                                    'processing_started_at' => null,

                                    'next_retry_at' => null,

                                    'last_error_code' =>
                                        'worker_interrupted',

                                    'last_error_message' =>
                                        'Worker terhenti. Verifikasi posting pada platform tujuan.',

                                ])->save();

                                $current->logs()->create([

                                    'platform' =>
                                        $current->account?->platform
                                        ?? 'unknown',

                                    'action' => 'verify',

                                    'status' => 'uncertain',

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
     * Menghitung durasi pemrosesan
     * dalam satuan milidetik.
     */
    private function duration(
        float $startedAt
    ): int {

        return (int) round(
            (microtime(true) - $startedAt) * 1000
        );
    }
}
