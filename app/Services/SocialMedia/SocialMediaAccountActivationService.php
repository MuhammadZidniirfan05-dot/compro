<?php

namespace App\Services\SocialMedia;

use App\Models\SiteSetting;
use App\Models\SocialMediaAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class SocialMediaAccountActivationService
{
    public function __construct(
        private readonly MetaAccountVerificationService $verification
    ) {
    }

    /**
     * Mengaktifkan akun media sosial.
     */
    public function activate(
        string $platform,
        User $user
    ): array {

        $this->authorize($user);

        $this->validatePlatform($platform);

        // Aktivasi dilakukan ketika sakelar utama
        // publikasi masih dinonaktifkan.

        if (config('social_media.publishing.enabled')) {

            throw new RuntimeException(
                'Nonaktifkan publikasi otomatis sebelum mengaktifkan akun.'
            );

        }

        $account = SocialMediaAccount::query()
            ->where('platform', $platform)
            ->first();

        if ($account === null) {

            throw new RuntimeException(
                'Konfigurasi akun belum tersedia.'
            );

        }

        if (
            blank($account->access_token)
            || blank($account->external_account_id)
        ) {

            throw new RuntimeException(
                'Konfigurasi Account ID atau Access Token belum lengkap.'
            );

        }

        if ($account->tokenHasExpired()) {

            throw new RuntimeException(
                'Access Token telah kedaluwarsa.'
            );

        }

        // Verifikasi identitas akun menggunakan GET.
        // Tidak membuat postingan.

        $result = $this->verification
            ->verify($platform);

        if (! ($result['success'] ?? false)) {

            throw new RuntimeException(
                'Koneksi akun belum berhasil diverifikasi.'
            );

        }

        return DB::transaction(
            function () use (
                $account,
                $platform
            ): array {

                $current = SocialMediaAccount::query()
                    ->whereKey($account->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Memastikan konfigurasi tidak berubah
                // selama proses verifikasi.

                if (
                    $current->external_account_id
                        !== $account->external_account_id
                    || $current->getRawOriginal('access_token')
                        !== $account->getRawOriginal('access_token')
                ) {

                    throw new RuntimeException(
                        'Konfigurasi akun berubah. Lakukan verifikasi ulang.'
                    );

                }

                if (
                    $current->connected_at === null
                    || blank($current->access_token)
                    || $current->tokenHasExpired()
                ) {

                    throw new RuntimeException(
                        'Akun belum memenuhi persyaratan aktivasi.'
                    );

                }

                if (config(
                    'social_media.publishing.enabled'
                )) {

                    throw new RuntimeException(
                        'Publikasi otomatis harus dinonaktifkan.'
                    );

                }

                $current->forceFill([

                    'is_active' => true,

                ])->save();

                return [

                    'platform' => $platform,

                    'name' => $current->name,

                    'is_active' => true,

                    'message' =>
                        'Akun berhasil diaktifkan. Pengiriman eksternal tetap mengikuti sakelar utama publikasi.',

                ];
            }
        );
    }

    /**
     * Menonaktifkan akun media sosial.
     */
    public function deactivate(
        string $platform,
        User $user
    ): array {

        $this->authorize($user);

        $this->validatePlatform($platform);

        return DB::transaction(
            function () use (
                $platform
            ): array {

                $account = SocialMediaAccount::query()
                    ->where('platform', $platform)
                    ->lockForUpdate()
                    ->first();

                if ($account === null) {

                    throw new RuntimeException(
                        'Konfigurasi akun belum tersedia.'
                    );

                }

                // Tidak menghapus token maupun
                // riwayat publikasi.

                $account->forceFill([

                    'is_active' => false,

                ])->save();

                return [

                    'platform' => $platform,

                    'name' => $account->name,

                    'is_active' => false,

                    'message' =>
                        'Akun berhasil dinonaktifkan. Distribusi baru tidak akan diproses melalui akun ini.',

                ];
            }
        );
    }

    /**
     * Memvalidasi platform.
     */
    private function validatePlatform(
        string $platform
    ): void {

        if (! array_key_exists(
            $platform,
            SocialMediaAccount::PLATFORMS
        )) {

            throw new RuntimeException(
                'Platform media sosial tidak didukung.'
            );

        }
    }

    /**
     * Membatasi pengelolaan akun
     * kepada administrator berwenang.
     */
    private function authorize(
        User $user
    ): void {

        Gate::forUser($user)->authorize(
            'viewAny',
            SiteSetting::class
        );
    }
}
