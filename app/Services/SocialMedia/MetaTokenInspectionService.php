<?php

namespace App\Services\SocialMedia;

use App\Models\SocialMediaAccount;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

class MetaTokenInspectionService
{
    /**
     * Permission minimum untuk setiap platform.
     */
    private const REQUIRED_SCOPES = [

        'facebook' => [
            'pages_show_list',
            'pages_read_engagement',
            'pages_manage_posts',
        ],

        'instagram' => [
            'pages_show_list',
            'pages_read_engagement',
            'instagram_basic',
            'instagram_content_publish',
        ],

    ];

    /**
     * Memeriksa metadata token.
     *
     * Tidak melakukan publikasi konten.
     */
    public function inspect(
        SocialMediaAccount $account
    ): array {

        $appId = trim(
            (string) config('social_media.meta.app_id')
        );

        $appSecret = trim(
            (string) config('meta_token.app_secret')
        );

        $version = (string) config(
            'social_media.meta.version',
            'v27.0'
        );

        if (
            ! ctype_digit($appId)
            || blank($appSecret)
            || str_contains($appSecret, 'TEMPEL_')
            || ! preg_match('/^v[0-9]+\.[0-9]+$/', $version)
        ) {

            return $this->result(
                'unavailable',
                'missing_app_credentials'
            );

        }

        try {

            $token = (string) $account->access_token;

            if (blank($token)) {

                return $this->result(
                    'invalid',
                    'missing_token'
                );

            }

            // App Access Token hanya digunakan di server.

            $appToken = $appId . '|' . $appSecret;

            $response = Http::acceptJson()

                ->withToken($appToken)

                ->withOptions([
                    'allow_redirects' => false,
                ])

                ->connectTimeout(5)

                ->timeout(
                    (int) config(
                        'meta_token.timeout',
                        10
                    )
                )

                ->get(
                    'https://graph.facebook.com/'
                        . $version
                        . '/debug_token',
                    [
                        'input_token' => $token,
                    ]
                );

            if (! $response->successful()) {

                return $this->result(
                    'unavailable',
                    'token_inspection_unavailable'
                );

            }

            $data = $response->json('data');

            if (
                ! is_array($data)
                || ! is_bool($data['is_valid'] ?? null)
            ) {

                return $this->result(
                    'unavailable',
                    'invalid_inspection_response'
                );

            }

            // Token dinyatakan tidak valid oleh Meta.

            if ($data['is_valid'] === false) {

                return $this->result(
                    'invalid',
                    'token_invalid'
                );

            }

            // Memastikan token berasal dari aplikasi BATANI.

            if (
                (string) ($data['app_id'] ?? '')
                    !== $appId
            ) {

                return $this->result(
                    'invalid',
                    'token_app_mismatch'
                );

            }

            $type = strtoupper(
                (string) ($data['type'] ?? '')
            );

            if ($type === '') {

                return $this->result(
                    'unavailable',
                    'missing_token_type'
                );

            }

            if ($type !== 'PAGE') {

                return $this->result(
                    'invalid',
                    'invalid_token_type'
                );

            }

            // Memeriksa identitas Facebook Page
            // jika dikembalikan oleh Meta.

            $profileId = (string) (
                $data['profile_id'] ?? ''
            );

            $expectedPageId = (string) config(
                'social_media.meta.facebook.page_id'
            );

            if (
                $profileId !== ''
                && $profileId !== $expectedPageId
            ) {

                return $this->result(
                    'invalid',
                    'token_page_mismatch'
                );

            }

            // Memeriksa cakupan izin.

            $scopes = $data['scopes'] ?? null;

            if (! is_array($scopes)) {

                return $this->result(
                    'unavailable',
                    'missing_token_scopes'
                );

            }

            $required = self::REQUIRED_SCOPES[
                $account->platform
            ] ?? null;

            if ($required === null) {

                return $this->result(
                    'invalid',
                    'unsupported_platform'
                );

            }

            $missingScopes = array_values(
                array_diff($required, $scopes)
            );

            if ($missingScopes !== []) {

                return $this->result(
                    'invalid',
                    'missing_permissions',
                    [
                        'missing_scopes' => $missingScopes,
                    ]
                );

            }

            // Memeriksa masa berlaku token.

            if (
                ! isset($data['expires_at'])
                || ! is_numeric($data['expires_at'])
            ) {

                return $this->result(
                    'unavailable',
                    'missing_token_expiry'
                );

            }

            $tokenExpiresAt = $this->timestamp(
                $data['expires_at']
            );

            $dataExpiresAt = $this->timestamp(
                $data['data_access_expires_at'] ?? null
            );

            $metadata = [

                'token_expires_at' => $tokenExpiresAt,

                'data_access_expires_at' => $dataExpiresAt,

            ];

            if (
                $tokenExpiresAt !== null
                && $tokenExpiresAt->lte(now())
            ) {

                return $this->result(
                    'invalid',
                    'token_expired',
                    $metadata
                );

            }

            if (
                $dataExpiresAt !== null
                && $dataExpiresAt->lte(now())
            ) {

                return $this->result(
                    'invalid',
                    'data_access_expired',
                    $metadata
                );

            }

            return $this->result(
                'valid',
                null,
                $metadata
            );

        } catch (Throwable $exception) {

            // Jangan menyimpan exception mentah.
            // Request mengandung kredensial rahasia.

            return $this->result(
                'unavailable',
                'token_inspection_error'
            );
        }
    }

    /**
     * Mengonversi Unix timestamp dari Meta.
     *
     * Nilai nol berarti tidak ada tanggal
     * kedaluwarsa yang ditetapkan.
     */
    private function timestamp(
        mixed $value
    ): ?Carbon {

        if (! is_numeric($value)) {
            return null;
        }

        $timestamp = (int) $value;

        if ($timestamp <= 0) {
            return null;
        }

        return Carbon::createFromTimestamp(
            $timestamp,
            config('app.timezone', 'UTC')
        );
    }

    /**
     * Menghasilkan metadata aman.
     */
    private function result(
        string $status,
        ?string $errorCode = null,
        array $metadata = []
    ): array {

        return array_merge(
            [
                'status' => $status,
                'error_code' => $errorCode,
            ],
            $metadata
        );
    }
}
