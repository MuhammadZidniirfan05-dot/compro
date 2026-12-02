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

        $this->assertPublishingDisabled();

        // MENGAMBIL KONFIGURASI AKUN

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

            || blank(
                $account->external_account_id
            )
        ) {

            throw new RuntimeException(
                'Konfigurasi Account ID atau Access Token belum lengkap.'
            );
        }

        // VERIFIKASI AKUN
        //
        // Hanya menggunakan request GET.
        // Tidak mengirim postingan.

        $result = $this->verification
            ->verify($platform);

        if (
            ! ($result['success'] ?? false)

            || ($result['verification_status'] ?? null)
                !== 'valid'
        ) {

            throw new RuntimeException(
                'Koneksi akun belum berhasil diverifikasi.'
            );
        }

        // AKTIVASI AKUN

        return DB::transaction(
            function () use (
                $account,
                $platform,
                $result,
                $user
            ): array {

                $this->authorize($user);

                $this->assertPublishingDisabled();

                $current = SocialMediaAccount::query()

                    ->whereKey(
                        $account->getKey()
                    )

                    ->lockForUpdate()

                    ->firstOrFail();

                // Memastikan konfigurasi
                // tidak berubah setelah verifikasi.

                if (
                    $current->platform !== $platform

                    || (string) $current->external_account_id

                        !== (string) $account->external_account_id

                    || $current->getRawOriginal(
                        'access_token'
                    )

                        !== $account->getRawOriginal(
                            'access_token'
                        )

                    || $current->is_active
                        !== $account->is_active
                ) {

                    throw new RuntimeException(
                        'Konfigurasi akun berubah. Lakukan verifikasi ulang.'
                    );
                }

                // Memastikan hasil verifikasi
                // merupakan hasil terbaru.

                if (
                    $current->last_verification_at
                        ?->toIso8601String()

                        !== ($result['last_verification_at'] ?? null)

                    || $current->connected_at
                        ?->toIso8601String()

                        !== ($result['connected_at'] ?? null)
                ) {

                    throw new RuntimeException(
                        'Hasil verifikasi akun berubah. Lakukan verifikasi ulang.'
                    );
                }

                // PERIKSA SELURUH TOKEN LIFECYCLE
                //
                // Tidak mensyaratkan is_active
                // karena akun baru akan diaktifkan.

                if (
                    ! $current->hasValidVerification()
                ) {

                    throw new RuntimeException(
                        'Akun belum memenuhi persyaratan Token Lifecycle.'
                    );
                }

                // Periksa kembali identitas akun.

                $expectedId = match ($platform) {

                    'facebook' => config(
                        'social_media.meta.facebook.page_id'
                    ),

                    'instagram' => config(
                        'social_media.meta.instagram.account_id'
                    ),
                };

                if (
                    blank($expectedId)

                    || (string) $expectedId

                        !== (string) $current->external_account_id
                ) {

                    throw new RuntimeException(
                        'Identitas akun tidak sesuai konfigurasi BATANI.'
                    );
                }

                // AKTIFKAN AKUN

                $current->forceFill([

                    'is_active' => true,

                ])->save();

                // Memastikan akun memenuhi
                // pemeriksaan kesiapan Model.

                if (! $current->isConfigured()) {

                    throw new RuntimeException(
                        'Akun belum siap digunakan untuk publikasi.'
                    );
                }

                return [

                    'platform' =>
                        $platform,

                    'name' =>
                        $current->name,

                    'is_active' =>
                        true,

                    'verification_status' =>
                        $current->verification_status,

                    'message' =>
                        'Akun berhasil diaktifkan dan terverifikasi. Pengiriman eksternal tetap mengikuti sakelar utama publikasi.',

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
                $platform,
                $user
            ): array {

                $this->authorize($user);

                $account = SocialMediaAccount::query()

                    ->where(
                        'platform',
                        $platform
                    )

                    ->lockForUpdate()

                    ->first();

                if ($account === null) {

                    throw new RuntimeException(
                        'Konfigurasi akun belum tersedia.'
                    );
                }

                // Nonaktifkan akun dan batalkan
                // kelayakan verifikasi sebelumnya.
                //
                // Access Token dan riwayat publikasi
                // tetap dipertahankan.

                $account->forceFill([

                    'is_active' => false,

                    'verification_status' =>
                        'pending',

                    'connected_at' =>
                        null,

                ])->save();

                return [

                    'platform' =>
                        $platform,

                    'name' =>
                        $account->name,

                    'is_active' =>
                        false,

                    'verification_status' =>
                        'pending',

                    'message' =>
                        'Akun berhasil dinonaktifkan. Distribusi baru dihentikan dan aktivasi kembali membutuhkan verifikasi ulang.',

                ];
            }
        );
    }

    /**
     * Memastikan sakelar utama publikasi
     * masih dinonaktifkan.
     */
    private function assertPublishingDisabled(): void
    {
        if (config(
            'social_media.publishing.enabled',
            false
        )) {

            throw new RuntimeException(
                'Nonaktifkan publikasi otomatis sebelum mengaktifkan akun.'
            );
        }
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
     * Membatasi pengelolaan akun kepada
     * administrator berwenang.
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
