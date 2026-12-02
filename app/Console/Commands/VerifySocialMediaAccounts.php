<?php

namespace App\Console\Commands;

use App\Services\SocialMedia\MetaAccountVerificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

class VerifySocialMediaAccounts extends Command
{
    protected $signature = 'social-media:verify-accounts
        {--all : Verifikasi seluruh platform}
        {--platform= : Verifikasi platform tertentu}';

    protected $description =
        'Memeriksa validitas token dan koneksi akun media sosial BATANI';

    /**
     * Menjalankan pemeriksaan akun.
     */
    public function handle(
        MetaAccountVerificationService $verification
    ): int {

        $platform = $this->option('platform');

        $verifyAll = (bool) $this->option('all');

        // VALIDASI ARGUMEN

        if (
            $verifyAll
            && $platform !== null
        ) {

            $this->error(
                'Gunakan --all atau --platform, bukan keduanya.'
            );

            return self::FAILURE;
        }

        if (
            $platform !== null
            && ! in_array(
                $platform,
                ['facebook', 'instagram'],
                true
            )
        ) {

            $this->error(
                'Platform harus facebook atau instagram.'
            );

            return self::FAILURE;
        }

        // MENCEGAH VERIFIKASI BERSAMAAN

        $lock = Cache::lock(
            'batani:meta-account-verification',
            600
        );

        try {

            if (! $lock->get()) {

                $this->warn(
                    'Verifikasi akun sedang berlangsung.'
                );

                return self::SUCCESS;
            }

            $this->info(
                'Pemeriksaan koneksi media sosial BATANI.'
            );

            // VERIFIKASI PLATFORM TERTENTU

            if ($platform !== null) {

                $result = $verification->verify(
                    $platform
                );

                $this->displayResult(
                    $platform,
                    $result
                );

                return ($result['success'] ?? false)
                    ? self::SUCCESS
                    : self::FAILURE;
            }

            // VERIFIKASI SELURUH PLATFORM

            if ($verifyAll) {

                $results = $verification->verifyAll();

                $success = true;

                foreach (
                    $results as $platform => $result
                ) {

                    $this->displayResult(
                        $platform,
                        $result
                    );

                    if (
                        ! ($result['success'] ?? false)
                    ) {

                        $success = false;

                    }
                }

                return $success
                    ? self::SUCCESS
                    : self::FAILURE;
            }

            // VERIFIKASI AKUN AKTIF YANG JATUH TEMPO

            $processed = $verification
                ->verifyActiveDue();

            if ($processed === 0) {

                $this->info(
                    'Tidak ada akun yang memerlukan verifikasi ulang.'
                );

            } else {

                $this->info(
                    "Jumlah akun yang diperiksa: {$processed}"
                );

            }

            return self::SUCCESS;

        } catch (Throwable $exception) {

            // Jangan menampilkan exception mentah,
            // Access Token, API Key, atau App Secret.

            $this->error(
                'Pemeriksaan akun gagal dijalankan. Periksa konfigurasi sistem.'
            );

            return self::FAILURE;

        } finally {

            $lock->release();

        }
    }

    /**
     * Menampilkan hasil verifikasi tanpa kredensial.
     */
    private function displayResult(
        string $platform,
        array $result
    ): void {

        $label = ucfirst($platform);

        if ($result['success'] ?? false) {

            $this->info(
                "{$label}: Verifikasi berhasil."
            );

            if (
                filled(
                    $result['effective_expires_at']
                    ?? null
                )
            ) {

                $this->line(
                    'Batas efektif akses: '
                    . $result['effective_expires_at']
                );

            }

            return;
        }

        $this->warn(
            "{$label}: Verifikasi belum berhasil."
        );

        if (
            $result['account_deactivated']
            ?? false
        ) {

            $this->warn(
                'Akun telah dinonaktifkan.'
            );

        } elseif (
            $result['verification_cleared']
            ?? false
        ) {

            $this->warn(
                'Koneksi membutuhkan verifikasi ulang.'
            );

        }
    }
}
