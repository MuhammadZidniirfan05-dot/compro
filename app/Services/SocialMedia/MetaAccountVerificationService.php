<?php

namespace App\Services\SocialMedia;

use App\Models\SocialMediaAccount;
use Illuminate\Support\Facades\DB;
use Throwable;

class MetaAccountVerificationService
{
    public function __construct(
        private readonly MetaApiClient $client
    ) {
    }

    /**
     * Memeriksa koneksi Facebook dan Instagram.
     */
    public function verifyAll(): array
    {
        return [
            'facebook' => $this->verify('facebook'),

            'instagram' => $this->verify('instagram'),
        ];
    }

    /**
     * Memeriksa koneksi satu platform.
     */
    public function verify(string $platform): array
    {
        if (! array_key_exists(
            $platform,
            SocialMediaAccount::PLATFORMS
        )) {
            return $this->failure(
                'Platform tidak didukung.'
            );
        }

        try {

            $account = SocialMediaAccount::query()
                ->where('platform', $platform)
                ->first();

            if ($account === null) {

                return $this->failure(
                    'Konfigurasi akun belum tersedia.'
                );

            }

            if (
                blank($account->access_token)
                || blank($account->external_account_id)
            ) {

                return $this->failure(
                    'Access Token atau Account ID belum tersedia.'
                );

            }

            if ($account->tokenHasExpired()) {

                return $this->failure(
                    'Access Token telah kedaluwarsa.'
                );

            }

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
                    !== (string) $account->external_account_id
            ) {

                return $this->failure(
                    'Account ID tidak sesuai dengan konfigurasi.'
                );

            }

            // Pemeriksaan akun menggunakan GET.

            $identity = match ($platform) {

                'facebook' =>
                    $this->verifyFacebook($account),

                'instagram' =>
                    $this->verifyInstagram($account),

            };

            if (
                (string) ($identity['id'] ?? '')
                    !== (string) $expectedId
            ) {

                return $this->failure(
                    'Identitas akun Meta tidak sesuai.'
                );

            }

            // Simpan waktu verifikasi yang berhasil.

            $verified = DB::transaction(
                function () use ($account): bool {

                    $current = SocialMediaAccount::query()
                        ->whereKey($account->id)
                        ->lockForUpdate()
                        ->first();

                    if (
                        $current === null
                        || $current->external_account_id
                            !== $account->external_account_id
                        || $current->getRawOriginal('access_token')
                            !== $account->getRawOriginal('access_token')
                    ) {

                        return false;

                    }

                    $current->forceFill([

                        'connected_at' => now(),

                    ])->save();

                    return true;
                }
            );

            if (! $verified) {

                return $this->failure(
                    'Konfigurasi akun berubah. Lakukan verifikasi ulang.'
                );

            }

            return [

                'success' => true,

                'platform' => $platform,

                'account_id' => (string) $expectedId,

                'name' => $identity['name']
                    ?? $identity['username']
                    ?? $account->name,

                'message' =>
                    'Pemeriksaan koneksi berhasil.',

            ];

        } catch (MetaApiException $exception) {

            return $this->failure(
                'Pemeriksaan akses Meta belum berhasil.',
                $exception->errorCode
            );

        } catch (Throwable $exception) {

            return $this->failure(
                'Terjadi kendala saat memeriksa konfigurasi akun.'
            );

        }
    }

    /**
     * Memeriksa identitas Page berdasarkan token.
     */
    private function verifyFacebook(
        SocialMediaAccount $account
    ): array {

        return $this->client->get(

            'me',

            (string) $account->access_token,

            [
                'fields' => 'id,name',
            ]

        );
    }

    /**
     * Memeriksa akses akun Instagram.
     */
    private function verifyInstagram(
        SocialMediaAccount $account
    ): array {

        return $this->client->get(

            (string) $account->external_account_id,

            (string) $account->access_token,

            [
                'fields' => 'id,username',
            ]

        );
    }

    /**
     * Respons kegagalan tanpa informasi rahasia.
     */
    private function failure(
        string $message,
        ?string $errorCode = null
    ): array {

        return [

            'success' => false,

            'message' => $message,

            'error_code' => $errorCode,

        ];
    }
}
