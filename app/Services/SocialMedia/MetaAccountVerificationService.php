<?php

namespace App\Services\SocialMedia;

use App\Models\SocialMediaAccount;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

class MetaAccountVerificationService
{
    public function __construct(
        private readonly MetaApiClient $client,
        private readonly MetaTokenInspectionService $inspection
    ) {
    }

    /**
     * Memeriksa seluruh platform.
     */
    public function verifyAll(): array
    {
        return [
            'facebook' => $this->verify('facebook'),
            'instagram' => $this->verify('instagram'),
        ];
    }

    /**
     * Memeriksa akun aktif yang sudah
     * waktunya diverifikasi kembali.
     */
    public function verifyActiveDue(): int
    {
        $interval = max(
            1,
            (int) config(
                'meta_token.verification_interval_minutes',
                60
            )
        );

        $retryInterval = max(
            1,
            (int) config(
                'meta_token.retry_interval_minutes',
                5
            )
        );

        $regularCutoff = now()
            ->subMinutes($interval);

        $retryCutoff = now()
            ->subMinutes($retryInterval);

        $processed = 0;

        SocialMediaAccount::query()

            ->where('is_active', true)

            ->whereIn(
                'platform',
                array_keys(
                    SocialMediaAccount::PLATFORMS
                )
            )

            ->where(
                function (Builder $query) use (
                    $regularCutoff,
                    $retryCutoff
                ): void {

                    // Akun belum pernah diperiksa.

                    $query->whereNull(
                        'last_verification_at'
                    )

                    // Verifikasi rutin akun valid.

                    ->orWhere(
                        function (Builder $validQuery) use (
                            $regularCutoff
                        ): void {

                            $validQuery

                                ->where(
                                    'verification_status',
                                    'valid'
                                )

                                ->where(
                                    function (Builder $dueQuery) use (
                                        $regularCutoff
                                    ): void {

                                        $dueQuery

                                            ->whereNull('connected_at')

                                            ->orWhere(
                                                'connected_at',
                                                '<=',
                                                $regularCutoff
                                            )

                                            ->orWhere(
                                                'connected_at',
                                                '>',
                                                now()
                                            )

                                            ->orWhere(
                                                'token_expires_at',
                                                '<=',
                                                now()
                                            )

                                            ->orWhere(
                                                'data_access_expires_at',
                                                '<=',
                                                now()
                                            );
                                    }
                                );
                        }
                    )

                    // Pemeriksaan ulang setelah
                    // gangguan sementara.

                    ->orWhere(
                        function (Builder $retryQuery) use (
                            $retryCutoff
                        ): void {

                            $retryQuery

                                ->where(
                                    'verification_status',
                                    '!=',
                                    'valid'
                                )

                                ->where(
                                    'last_verification_at',
                                    '<=',
                                    $retryCutoff
                                );
                        }
                    );
                }
            )

            ->chunkById(
                20,
                function ($accounts) use (
                    &$processed
                ): void {

                    foreach ($accounts as $account) {

                        $this->verify(
                            $account->platform
                        );

                        $processed++;
                    }
                }
            );

        return $processed;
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
                'Platform tidak didukung.',
                'unsupported_platform'
            );
        }

        $account = null;

        try {

            // 1. MENGAMBIL KONFIGURASI AKUN

            $account = SocialMediaAccount::query()
                ->where('platform', $platform)
                ->first();

            if ($account === null) {

                return $this->failure(
                    'Konfigurasi akun belum tersedia.',
                    'account_not_configured'
                );
            }

            if (
                blank($account->access_token)

                || blank(
                    $account->external_account_id
                )
            ) {

                return $this->rejectAccount(
                    $account,
                    'Access Token atau Account ID belum tersedia.',
                    'missing_account_credentials',
                    true
                );
            }

            // 2. VALIDASI IDENTITAS AKUN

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

                || ! ctype_digit(
                    (string) $expectedId
                )
            ) {

                return $this->rejectAccount(
                    $account,
                    'Konfigurasi identitas akun belum lengkap.',
                    'missing_account_configuration',
                    false
                );
            }

            if (
                (string) $expectedId

                !== (string) $account->external_account_id
            ) {

                return $this->rejectAccount(
                    $account,
                    'Identitas akun tidak sesuai konfigurasi.',
                    'account_id_mismatch',
                    true
                );
            }

            // 3. INSPEKSI TOKEN

            $inspection = $this->inspection
                ->inspect($account);

            $inspectionStatus =
                $inspection['status'] ?? 'unavailable';

            $errorCode = (string) (
                $inspection['error_code']
                ?? 'token_inspection_failed'
            );

            if ($inspectionStatus === 'invalid') {

                return $this->rejectAccount(
                    $account,
                    $this->inspectionMessage($errorCode),
                    $errorCode,
                    true
                );
            }

            if ($inspectionStatus !== 'valid') {

                return $this->rejectAccount(
                    $account,
                    $this->inspectionMessage($errorCode),
                    $errorCode,
                    false
                );
            }

            // 4. MASA BERLAKU TOKEN DAN AKSES DATA

            $tokenExpiresAt =
                $inspection['token_expires_at'] ?? null;

            $dataAccessExpiresAt =
                $inspection['data_access_expires_at'] ?? null;

            if (
                (
                    $tokenExpiresAt !== null

                    && ! (
                        $tokenExpiresAt instanceof CarbonInterface
                    )
                )

                || (
                    $dataAccessExpiresAt !== null

                    && ! (
                        $dataAccessExpiresAt instanceof CarbonInterface
                    )
                )
            ) {

                return $this->rejectAccount(
                    $account,
                    'Format informasi kedaluwarsa tidak sesuai.',
                    'invalid_expiration',
                    false
                );
            }

            if (
                $tokenExpiresAt !== null

                && $tokenExpiresAt->lte(now())
            ) {

                return $this->rejectAccount(
                    $account,
                    'Access Token telah kedaluwarsa.',
                    'token_expired',
                    true
                );
            }

            if (
                $dataAccessExpiresAt !== null

                && $dataAccessExpiresAt->lte(now())
            ) {

                return $this->rejectAccount(
                    $account,
                    'Masa berlaku akses data Meta telah berakhir.',
                    'data_access_expired',
                    true
                );
            }

            // 5. VERIFIKASI IDENTITAS PLATFORM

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

                return $this->rejectAccount(
                    $account,
                    'Identitas akun yang dikembalikan Meta tidak sesuai.',
                    'identity_mismatch',
                    true
                );
            }

            // 6. SIMPAN HASIL TOKEN LIFECYCLE

            $verifiedAccount = DB::transaction(
                function () use (
                    $account,
                    $tokenExpiresAt,
                    $dataAccessExpiresAt
                ): ?SocialMediaAccount {

                    $current = SocialMediaAccount::query()

                        ->whereKey(
                            $account->getKey()
                        )

                        ->lockForUpdate()

                        ->first();

                    if (
                        $current === null

                        || ! $this->sameConfiguration(
                            $current,
                            $account
                        )
                    ) {

                        return null;
                    }

                    $verifiedAt = now();

                    $current->forceFill([

                        'verification_status' =>
                            'valid',

                        'last_verification_at' =>
                            $verifiedAt,

                        'connected_at' =>
                            $verifiedAt,

                        'token_expires_at' =>
                            $tokenExpiresAt,

                        'data_access_expires_at' =>
                            $dataAccessExpiresAt,

                    ])->save();

                    // Verifikasi tidak mengaktifkan
                    // akun secara otomatis.

                    return $current->refresh();
                }
            );

            if ($verifiedAccount === null) {

                return $this->failure(
                    'Konfigurasi akun berubah. Lakukan verifikasi ulang.',
                    'configuration_changed'
                );
            }

            // 7. HASIL VERIFIKASI

            $effectiveExpiresAt =
                $this->effectiveExpiration(
                    $tokenExpiresAt,
                    $dataAccessExpiresAt
                );

            return [

                'success' => true,

                'platform' => $platform,

                'account_id' =>
                    (string) $expectedId,

                'name' =>
                    $identity['name']
                    ?? $identity['username']
                    ?? $verifiedAccount->name,

                'username' =>
                    $identity['username'] ?? null,

                'token_valid' => true,

                'token_type' => 'PAGE',

                'verification_status' =>
                    'valid',

                'last_verification_at' =>
                    $verifiedAccount->last_verification_at
                        ?->toIso8601String(),

                'connected_at' =>
                    $verifiedAccount->connected_at
                        ?->toIso8601String(),

                'token_expires_at' =>
                    $tokenExpiresAt
                        ?->toIso8601String(),

                'data_access_expires_at' =>
                    $dataAccessExpiresAt
                        ?->toIso8601String(),

                'effective_expires_at' =>
                    $effectiveExpiresAt
                        ?->toIso8601String(),

                'missing_permissions' => [],

                'message' =>
                    'Validitas token, permission, dan identitas akun berhasil diperiksa.',

                'error_code' => null,

            ];

        } catch (MetaApiException $exception) {

            if ($account !== null) {

                $invalidIdentity = in_array(
                    $exception->errorCode,
                    [
                        'facebook_page_mismatch',
                        'instagram_link_mismatch',
                    ],
                    true
                );

                return $this->rejectAccount(
                    $account,
                    'Koneksi Meta API belum berhasil diverifikasi.',
                    $exception->errorCode,
                    $invalidIdentity
                );
            }

            return $this->failure(
                'Koneksi Meta API belum berhasil diverifikasi.',
                $exception->errorCode
            );

        } catch (Throwable $exception) {

            // Jangan menampilkan exception mentah,
            // token, atau App Secret.

            if ($account !== null) {

                return $this->rejectAccount(
                    $account,
                    'Terjadi kendala saat memeriksa koneksi.',
                    'verification_error',
                    false
                );
            }

            return $this->failure(
                'Konfigurasi akun belum dapat diperiksa.',
                'verification_error'
            );
        }
    }

    /**
     * Memeriksa identitas Facebook Page.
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
     * Memeriksa Instagram Business Account
     * dan hubungannya dengan Facebook Page.
     */
    private function verifyInstagram(
        SocialMediaAccount $account
    ): array {

        $page = $this->client->get(

            'me',

            (string) $account->access_token,

            [
                'fields' =>
                    'id,instagram_business_account{id,username}',
            ]
        );

        $expectedPageId = (string) config(
            'social_media.meta.facebook.page_id'
        );

        if (
            blank($expectedPageId)

            || (string) ($page['id'] ?? '')
                !== $expectedPageId
        ) {

            throw new MetaApiException(
                'facebook_page_mismatch',
                'Facebook Page tidak sesuai konfigurasi.'
            );
        }

        $instagram =
            $page['instagram_business_account'] ?? null;

        if (
            ! is_array($instagram)

            || (string) ($instagram['id'] ?? '')
                !== (string) $account->external_account_id
        ) {

            throw new MetaApiException(
                'instagram_link_mismatch',
                'Instagram tidak terhubung dengan Facebook Page BATANI.'
            );
        }

        return $this->client->get(

            (string) $account->external_account_id,

            (string) $account->access_token,

            [
                'fields' => 'id,username',
            ]
        );
    }

    /**
     * Memilih batas kedaluwarsa terdekat.
     */
    private function effectiveExpiration(
        ?CarbonInterface $tokenExpiration,
        ?CarbonInterface $dataExpiration
    ): ?CarbonInterface {

        if ($tokenExpiration === null) {
            return $dataExpiration;
        }

        if ($dataExpiration === null) {
            return $tokenExpiration;
        }

        return $tokenExpiration->lte(
            $dataExpiration
        )
            ? $tokenExpiration
            : $dataExpiration;
    }

    /**
     * Memastikan konfigurasi tidak berubah
     * selama pemeriksaan berlangsung.
     */
    private function sameConfiguration(
        SocialMediaAccount $current,
        SocialMediaAccount $previous
    ): bool {

        $fields = [

            'platform',

            'external_account_id',

            'access_token',

            'connected_at',

            'last_verification_at',

            'verification_status',

            'token_expires_at',

            'data_access_expires_at',

            'is_active',

            'updated_at',

        ];

        foreach ($fields as $field) {

            if (
                $current->getRawOriginal($field)

                !== $previous->getRawOriginal($field)
            ) {

                return false;
            }
        }

        return true;
    }

    /**
     * Menyimpan hasil verifikasi yang gagal.
     */
    private function rejectAccount(
        SocialMediaAccount $account,
        string $message,
        string $errorCode,
        bool $deactivate
    ): array {

        try {

            $updated = DB::transaction(
                function () use (
                    $account,
                    $deactivate
                ): bool {

                    $current = SocialMediaAccount::query()

                        ->whereKey(
                            $account->getKey()
                        )

                        ->lockForUpdate()

                        ->first();

                    if (
                        $current === null

                        || ! $this->sameConfiguration(
                            $current,
                            $account
                        )
                    ) {

                        return false;
                    }

                    $attributes = [

                        'verification_status' =>
                            $deactivate
                                ? 'invalid'
                                : 'unavailable',

                        'last_verification_at' =>
                            now(),

                        'connected_at' =>
                            null,

                    ];

                    // Penonaktifan dilakukan jika
                    // token atau identitas terbukti
                    // tidak memenuhi persyaratan.

                    if ($deactivate) {

                        $attributes['is_active'] = false;
                    }

                    $current->forceFill(
                        $attributes
                    )->save();

                    return true;
                }
            );

            if (! $updated) {

                return $this->failure(
                    'Konfigurasi berubah. Verifikasi ulang diperlukan.',
                    'configuration_changed'
                );
            }

        } catch (Throwable $exception) {

            return $this->failure(
                'Hasil verifikasi gagal disimpan. Periksa database.',
                'verification_storage_failed'
            );
        }

        return array_merge(

            $this->failure(
                $message,
                $errorCode
            ),

            [

                'platform' =>
                    $account->platform,

                'verification_status' =>
                    $deactivate
                        ? 'invalid'
                        : 'unavailable',

                'account_deactivated' =>
                    $deactivate,

                'verification_cleared' =>
                    true,

            ]
        );
    }

    /**
     * Menyediakan pesan hasil inspeksi
     * tanpa informasi rahasia.
     */
    private function inspectionMessage(
        string $errorCode
    ): string {

        return match ($errorCode) {

            'missing_app_credentials' =>
                'Meta App ID atau App Secret belum dikonfigurasi.',

            'missing_token' =>
                'Access Token belum tersedia.',

            'token_invalid' =>
                'Access Token tidak lagi valid.',

            'token_app_mismatch' =>
                'Access Token berasal dari aplikasi Meta yang berbeda.',

            'invalid_token_type' =>
                'Sistem membutuhkan Page Access Token.',

            'token_page_mismatch' =>
                'Access Token tidak sesuai dengan Facebook Page BATANI.',

            'missing_permissions' =>
                'Permission publikasi yang diperlukan tidak tersedia.',

            'token_expired' =>
                'Access Token telah kedaluwarsa.',

            'data_access_expired' =>
                'Masa berlaku akses data Meta telah berakhir.',

            'missing_token_type',

            'missing_token_scopes',

            'missing_token_expiry',

            'invalid_inspection_response' =>
                'Informasi token yang diterima belum lengkap.',

            default =>
                'Validitas Access Token belum dapat diperiksa.',
        };
    }

    /**
     * Respons kegagalan yang aman.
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
