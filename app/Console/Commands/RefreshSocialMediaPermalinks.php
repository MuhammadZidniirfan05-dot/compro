<?php

namespace App\Console\Commands;

use App\Services\SocialMedia\SocialMediaPermalinkService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

class RefreshSocialMediaPermalinks extends Command
{
    protected $signature =
        'social-media:refresh-permalinks';

    protected $description =
        'Memperbarui permalink posting Facebook dan Instagram BATANI.';

    /**
     * Menjalankan pembaruan permalink.
     */
    public function handle(
        SocialMediaPermalinkService $permalinks
    ): int {

        // SAKELAR UTAMA PUBLIKASI

        if (! config(
            'social_media.publishing.enabled',
            false
        )) {

            $this->info(
                'Publikasi otomatis dinonaktifkan. Pemeriksaan permalink dilewati.'
            );

            return self::SUCCESS;
        }

        $lock = null;

        $acquired = false;

        try {

            // MENCEGAH PEMERIKSAAN BERSAMAAN

            $lock = Cache::lock(

                'batani:social-media:refresh-permalinks',

                600

            );

            $acquired = $lock->get();

            if (! $acquired) {

                $this->warn(
                    'Pemeriksaan permalink sedang berlangsung.'
                );

                return self::SUCCESS;
            }

            $this->info(
                'Memeriksa permalink publikasi media sosial BATANI.'
            );

            // MENJALANKAN SERVICE

            $summary =
                $permalinks->refreshMissing();

            // MENAMPILKAN HASIL PEMERIKSAAN

            $this->table(

                [
                    'Keterangan',
                    'Jumlah',
                ],

                [

                    [
                        'Akun diperiksa',

                        $summary['accounts_checked']
                            ?? 0,
                    ],

                    [
                        'Permalink diperbarui',

                        $summary['updated']
                            ?? 0,
                    ],

                    [
                        'Pemeriksaan akun gagal',

                        $summary['failed']
                            ?? 0,
                    ],

                    [
                        'Akun dilewati',

                        $summary['skipped']
                            ?? 0,
                    ],

                ]

            );

            if (
                ($summary['failed'] ?? 0) > 0
            ) {

                $this->warn(
                    'Sebagian pemeriksaan belum berhasil. Status publikasi tetap dipertahankan.'
                );

                return self::FAILURE;
            }

            $this->info(
                'Pemeriksaan permalink selesai. Tidak ada pengiriman ulang postingan.'
            );

            return self::SUCCESS;

        } catch (Throwable $exception) {

            // Jangan menampilkan exception mentah
            // karena dapat mengandung kredensial.

            $this->error(
                'Pembaruan permalink belum berhasil dijalankan. Periksa konfigurasi akun dan database.'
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
                        'Penguncian proses belum dapat dilepaskan. Lock akan kedaluwarsa sesuai batas waktu.'
                    );
                }
            }
        }
    }
}
