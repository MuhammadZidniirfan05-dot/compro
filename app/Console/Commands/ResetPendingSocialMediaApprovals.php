<?php

namespace App\Console\Commands;

use App\Models\SocialMediaPublication;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class ResetPendingSocialMediaApprovals extends Command
{
    protected $signature = 'social-media:reset-pending-approvals
        {--apply : Batalkan persetujuan setelah konfirmasi}';

    protected $description =
        'Meninjau dan membatalkan persetujuan distribusi lama sebelum aktivasi publikasi BATANI.';

    /**
     * Maksimal distribusi dalam satu proses.
     */
    private const BATCH_LIMIT = 100;

    /**
     * Menjalankan pemeriksaan persetujuan.
     */
    public function handle(): int
    {
        $apply = (bool) $this->option('apply');

        $lock = null;

        $acquired = false;

        try {

            $this->info(
                'BATANI — Pending Approval Protection'
            );

            $this->line(
                $apply
                    ? 'Mode pembatalan persetujuan.'
                    : 'Mode DRY RUN. Tidak ada data yang diubah.'
            );

            // MENGHITUNG DISTRIBUSI YANG MENUNGGU

            $totalPending = SocialMediaPublication::query()

                ->whereIn(
                    'status',
                    [
                        'scheduled',
                        'queued',
                    ]
                )

                ->count();

            // MENGHITUNG DISTRIBUSI YANG AMAN DIRESET

            $totalEligible = $this->eligibleQuery()
                ->count();

            $candidates = $this->eligibleQuery()

                ->with(
                    'account:id,platform'
                )

                ->orderBy('id')

                ->limit(self::BATCH_LIMIT)

                ->get();

            $this->table(

                [
                    'Keterangan',
                    'Jumlah',
                ],

                [
                    [
                        'Distribusi menunggu',
                        $totalPending,
                    ],

                    [
                        'Memenuhi kriteria reset',
                        $totalEligible,
                    ],

                    [
                        'Membutuhkan peninjauan khusus',
                        $totalPending - $totalEligible,
                    ],

                    [
                        'Kandidat pada proses ini',
                        $candidates->count(),
                    ],
                ]
            );

            if ($candidates->isEmpty()) {

                $this->info(
                    'Tidak ada distribusi yang memenuhi ketentuan reset.'
                );

                return self::SUCCESS;
            }

            // MENAMPILKAN KANDIDAT

            $rows = [];

            foreach ($candidates as $publication) {

                $rows[] = [

                    $publication->id,

                    ucfirst(
                        $publication->account?->platform
                            ?? 'unknown'
                    ),

                    $publication->status,

                    $publication->approved_at
                        ?->format('d/m/Y H:i')
                        ?? '-',

                    $publication->scheduled_at
                        ?->format('d/m/Y H:i')
                        ?? '-',

                ];
            }

            $this->table(

                [
                    'ID',
                    'Platform',
                    'Status',
                    'Disetujui',
                    'Jadwal',
                ],

                $rows

            );

            // MODE DRY RUN

            if (! $apply) {

                $this->info(
                    'Pemeriksaan selesai. Seluruh distribusi tetap dipertahankan.'
                );

                return self::SUCCESS;
            }

            // VALIDASI KEAMANAN

            $this->assertResetAllowed();

            if (! $this->input->isInteractive()) {

                throw new RuntimeException(
                    'Pembatalan persetujuan membutuhkan konfirmasi interaktif.'
                );
            }

            $this->warn(
                'Pastikan scheduler dan queue worker telah dihentikan serta backup database tersedia.'
            );

            if (! $this->confirm(
                'Batalkan persetujuan kandidat yang ditampilkan dan kembalikan distribusi menjadi Draft?',
                false
            )) {

                $this->info(
                    'Pembatalan tidak dilakukan.'
                );

                return self::SUCCESS;
            }

            // MENCEGAH PROSES RESET BERSAMAAN

            $lock = Cache::lock(

                'batani:social-media:reset-pending-approvals',

                600

            );

            $acquired = $lock->get();

            if (! $acquired) {

                $this->warn(
                    'Proses pembatalan persetujuan sedang berlangsung.'
                );

                return self::SUCCESS;
            }

            // HANYA MEMPROSES ID YANG SUDAH DITINJAU

            $candidateIds = $candidates
                ->pluck('id')
                ->all();

            $result = DB::transaction(

                function () use (
                    $candidateIds
                ): array {

                    $this->assertResetAllowed();

                    $publications = $this->eligibleQuery()

                        ->whereIn(
                            'id',
                            $candidateIds
                        )

                        ->orderBy('id')

                        ->lockForUpdate()

                        ->get();

                    $updated = 0;

                    foreach (
                        $publications as $publication
                    ) {

                        $this->resetApproval(
                            $publication
                        );

                        $updated++;
                    }

                    return [

                        'updated' => $updated,

                        'skipped' =>
                            count($candidateIds)
                            - $updated,

                    ];
                }
            );

            // HASIL PEMBATALAN

            $this->table(

                [
                    'Keterangan',
                    'Jumlah',
                ],

                [

                    [
                        'Distribusi dikembalikan ke Draft',
                        $result['updated'],
                    ],

                    [
                        'Distribusi dilewati',
                        $result['skipped'],
                    ],

                ]
            );

            $this->info(
                'Pembatalan persetujuan selesai.'
            );

            $this->line(
                'Caption, sumber konten, dan riwayat pengiriman tetap dipertahankan.'
            );

            return self::SUCCESS;

        } catch (Throwable $exception) {

            // Jangan menampilkan exception mentah
            // atau informasi konfigurasi rahasia.

            $this->error(
                'Proses dihentikan. Periksa sakelar publikasi, mode maintenance, status worker, antrean, dan koneksi database.'
            );

            return self::FAILURE;

        } finally {

            if (
                $lock !== null
                && $acquired
            ) {

                try {

                    $lock->release();

                } catch (Throwable $exception) {

                    $this->warn(
                        'Lock belum dapat dilepaskan dan akan kedaluwarsa sesuai batas waktunya.'
                    );
                }
            }
        }
    }

    /**
     * Mengambil distribusi yang memenuhi
     * ketentuan pembatalan persetujuan.
     */
    private function eligibleQuery(): Builder
    {
        return SocialMediaPublication::query()

            ->whereIn(
                'status',
                [
                    'scheduled',
                    'queued',
                ]
            )

            // Distribusi belum memiliki Post ID.

            ->whereNull(
                'external_post_id'
            )

            // Container Instagram yang sudah dibuat
            // membutuhkan penanganan khusus.

            ->whereNull(
                'external_container_id'
            )

            // Distribusi tidak sedang diproses.

            ->whereNull(
                'processing_started_at'
            );
    }

    /**
     * Memastikan proses dilakukan dalam
     * kondisi pemeliharaan yang terkendali.
     */
    private function assertResetAllowed(): void
    {
        // PUBLIKASI OTOMATIS HARUS NONAKTIF

        if (config(
            'social_media.publishing.enabled',
            false
        )) {

            throw new RuntimeException(
                'Publikasi otomatis masih aktif.'
            );
        }

        // APLIKASI HARUS DALAM MODE MAINTENANCE

        if (! app()->isDownForMaintenance()) {

            throw new RuntimeException(
                'Aplikasi belum berada dalam mode maintenance.'
            );
        }

        // DATABASE QUEUE HARUS DIGUNAKAN

        if (config(
            'queue.default'
        ) !== 'database') {

            throw new RuntimeException(
                'Konfigurasi queue tidak sesuai.'
            );
        }

        // TIDAK BOLEH ADA PENGIRIMAN AKTIF

        $publishing = SocialMediaPublication::query()

            ->where(
                'status',
                'publishing'
            )

            ->exists();

        if ($publishing) {

            throw new RuntimeException(
                'Masih terdapat distribusi yang sedang diproses.'
            );
        }

        // PERIKSA ANTREAN MEDIA SOSIAL

        $pendingJobs = DB::table('jobs')

            ->where(
                'queue',
                'social-media'
            )

            ->exists();

        if ($pendingJobs) {

            throw new RuntimeException(
                'Masih terdapat job media sosial dalam antrean.'
            );
        }
    }

    /**
     * Membatalkan persetujuan distribusi.
     *
     * Caption, media_path, attempt_count,
     * sumber konten, dan riwayat dipertahankan.
     */
    private function resetApproval(
        SocialMediaPublication $publication
    ): void {

        $previousStatus =
            $publication->status;

        $publication->forceFill([

            'status' => 'draft',

            'approved_by' => null,

            'approved_at' => null,

            'content_fingerprint' => null,

            'container_fingerprint' => null,

            'scheduled_at' => null,

            'queued_at' => null,

            'processing_started_at' => null,

            'next_retry_at' => null,

            'last_error_code' => null,

            'last_error_message' => null,

        ])->save();

        // MENCATAT RIWAYAT PEMBATALAN

        $publication->logs()->create([

            'platform' =>
                $publication->account?->platform
                    ?? 'unknown',

            'action' => 'cancel',

            'status' => 'success',

            'attempt_number' =>
                $publication->attempt_count,

            'message' =>
                'Persetujuan distribusi berstatus '
                . $previousStatus
                . ' dibatalkan melalui proses Production Safety. Distribusi dikembalikan ke Draft dan membutuhkan persetujuan ulang.',

        ]);
    }
}
