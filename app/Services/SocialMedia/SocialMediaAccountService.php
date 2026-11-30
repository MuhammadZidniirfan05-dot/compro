<?php

namespace App\Services\SocialMedia;

use App\Models\SocialMediaAccount;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SocialMediaAccountService
{
    /**
     * Menyimpan konfigurasi awal akun Meta.
     *
     * Tidak melakukan request ke Meta API
     * dan tidak mengaktifkan publikasi.
     */
    public function configureFromEnvironment(): array
    {
        if (config('social_media.publishing.enabled')) {

            throw new RuntimeException(
                'Nonaktifkan publikasi sebelum mengatur ulang akun.'
            );

        }

        $token = trim(
            (string) config(
                'social_media.meta.page_access_token'
            )
        );

        $facebookId = trim(
            (string) config(
                'social_media.meta.facebook.page_id'
            )
        );

        $instagramId = trim(
            (string) config(
                'social_media.meta.instagram.account_id'
            )
        );

        $facebookName = trim(
            (string) config(
                'social_media.meta.facebook.page_name'
            )
        );

        $instagramUsername = ltrim(
            trim(
                (string) config(
                    'social_media.meta.instagram.username'
                )
            ),
            '@'
        );

        // VALIDASI KONFIGURASI

        if (
            blank($token)
            || str_contains($token, 'TEMPEL_TOKEN')
        ) {

            throw new RuntimeException(
                'Meta Page Access Token belum dikonfigurasi.'
            );

        }

        if (
            ! ctype_digit($facebookId)
            || ! ctype_digit($instagramId)
        ) {

            throw new RuntimeException(
                'Facebook Page ID atau Instagram Account ID tidak valid.'
            );

        }

        if (blank($facebookName)) {

            throw new RuntimeException(
                'Nama Facebook Page belum diisi.'
            );

        }

        if (! preg_match(
            '/^[a-zA-Z0-9._]{1,30}$/',
            $instagramUsername
        )) {

            throw new RuntimeException(
                'Username Instagram tidak valid.'
            );

        }

        // MENYIMPAN KONFIGURASI AKUN

        return DB::transaction(
            function () use (
                $token,
                $facebookId,
                $instagramId,
                $facebookName,
                $instagramUsername
            ): array {

                $facebook = $this->storeAccount(
                    platform: 'facebook',
                    name: $facebookName,
                    externalAccountId: $facebookId,
                    username: null,
                    profileUrl:
                        'https://www.facebook.com/'
                        . $facebookId,
                    accessToken: $token
                );

                $instagram = $this->storeAccount(
                    platform: 'instagram',
                    name: $instagramUsername,
                    externalAccountId: $instagramId,
                    username: $instagramUsername,
                    profileUrl:
                        'https://www.instagram.com/'
                        . $instagramUsername
                        . '/',
                    accessToken: $token
                );

                return [

                    'facebook' =>
                        $this->safeAccountSummary(
                            $facebook
                        ),

                    'instagram' =>
                        $this->safeAccountSummary(
                            $instagram
                        ),

                ];
            }
        );
    }

    /**
     * Menyimpan konfigurasi setiap platform.
     */
    private function storeAccount(
        string $platform,
        string $name,
        string $externalAccountId,
        ?string $username,
        string $profileUrl,
        string $accessToken
    ): SocialMediaAccount {

        $account = SocialMediaAccount::query()
            ->where('platform', $platform)
            ->lockForUpdate()
            ->first();

        if ($account === null) {

            $account = new SocialMediaAccount();

        }

        // Mencegah perubahan akun yang sedang aktif.

        if (
            $account->exists
            && $account->is_active
        ) {

            throw new RuntimeException(
                'Nonaktifkan akun sebelum memperbarui konfigurasi.'
            );

        }

        // Mencegah perpindahan identitas akun
        // tanpa peninjauan riwayat publikasi.

        if (
            $account->exists
            && filled($account->external_account_id)
            && $account->external_account_id
                !== $externalAccountId
        ) {

            throw new RuntimeException(
                'Identitas akun berubah. Tinjau konfigurasi terlebih dahulu.'
            );

        }

        $account->forceFill([

            'platform' => $platform,

            'name' => $name,

            'external_account_id' =>
                $externalAccountId,

            'username' => $username,

            'profile_url' => $profileUrl,

            // Model menggunakan encrypted cast.

            'access_token' => $accessToken,

            // Debugger menunjukkan token Never Expires.

            'token_expires_at' => null,

            // Menunggu verifikasi dari Laravel.

            'connected_at' => null,

            // Publikasi masih dinonaktifkan.

            'is_active' => false,

        ])->save();

        return $account;
    }

    /**
     * Mengambil akun berdasarkan platform.
     */
    public function getAccount(
        string $platform
    ): ?SocialMediaAccount {

        if (! array_key_exists(
            $platform,
            SocialMediaAccount::PLATFORMS
        )) {

            throw new RuntimeException(
                'Platform tidak didukung.'
            );

        }

        return SocialMediaAccount::query()
            ->where('platform', $platform)
            ->first();
    }

    /**
     * Mengambil akun yang siap digunakan.
     */
    public function getConfiguredAccount(
        string $platform
    ): SocialMediaAccount {

        $account = $this->getAccount(
            $platform
        );

        if (
            $account === null
            || ! $account->isConfigured()
        ) {

            throw new RuntimeException(
                'Akun media sosial belum siap digunakan.'
            );

        }

        return $account;
    }

    /**
     * Informasi akun tanpa access token.
     */
    private function safeAccountSummary(
        SocialMediaAccount $account
    ): array {

        return [

            'platform' => $account->platform,

            'name' => $account->name,

            'external_account_id' =>
                $account->external_account_id,

            'username' => $account->username,

            'token_available' =>
                filled($account->access_token),

            'is_active' =>
                $account->is_active,

            'status' =>
                'Menunggu verifikasi koneksi Laravel',

        ];
    }
}
