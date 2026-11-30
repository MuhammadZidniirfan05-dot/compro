<?php

namespace App\Services\SocialMedia;

use Illuminate\Support\Facades\Http;
use Throwable;

class MetaApiClient
{
    /**
     * Mengambil informasi melalui Graph API.
     */
    public function get(
        string $endpoint,
        string $accessToken,
        array $parameters = []
    ): array {

        return $this->request(
            'GET',
            $endpoint,
            $accessToken,
            $parameters
        );
    }

    /**
     * Mengirim data melalui Graph API.
     */
    public function post(
        string $endpoint,
        string $accessToken,
        array $parameters = []
    ): array {

        if (! config('social_media.publishing.enabled')) {

            throw new MetaApiException(
                'publishing_disabled',
                'Publikasi media sosial belum diaktifkan.'
            );

        }

        return $this->request(
            'POST',
            $endpoint,
            $accessToken,
            $parameters
        );
    }

    /**
     * Menjalankan komunikasi dengan Meta.
     */
    private function request(
        string $method,
        string $endpoint,
        string $accessToken,
        array $parameters
    ): array {

        $endpoint = trim($endpoint, '/');

        if (! preg_match(
            '~^(?:me|[0-9]+)(?:/[a-z_]+)?$~',
            $endpoint
        )) {

            throw new MetaApiException(
                'invalid_endpoint',
                'Endpoint Meta tidak valid.'
            );

        }

        if (blank($accessToken)) {

            throw new MetaApiException(
                'missing_token',
                'Access Token belum tersedia.'
            );

        }

        $version = (string) config(
            'social_media.meta.version',
            'v27.0'
        );

        if (! preg_match(
            '/^v[0-9]+\.[0-9]+$/',
            $version
        )) {

            throw new MetaApiException(
                'invalid_api_version',
                'Versi Graph API tidak valid.'
            );

        }

        // Gunakan host resmi Meta.

        $url = 'https://graph.facebook.com/'
            . $version
            . '/'
            . $endpoint;

        // Token hanya dikirim melalui header.

        unset($parameters['access_token']);

        try {

            $client = Http::acceptJson()
                ->withToken($accessToken)
                ->withOptions([
                    'allow_redirects' => false,
                ])
                ->connectTimeout(
                    (int) config(
                        'social_media.meta.connect_timeout',
                        10
                    )
                )
                ->timeout(
                    (int) config(
                        'social_media.meta.timeout',
                        30
                    )
                );

            $response = $method === 'GET'

                ? $client->get(
                    $url,
                    $parameters
                )

                : $client->asForm()->post(
                    $url,
                    $parameters
                );

        } catch (Throwable $exception) {

            // Jangan menampilkan token atau request mentah.

            throw new MetaApiException(
                'connection_error',
                'Koneksi ke Meta API gagal.',
                null,
                $method === 'POST'
            );

        }

        $status = $response->status();

        $data = $response->json();

        if (
            ! $response->successful()
            || ! is_array($data)
            || isset($data['error'])
        ) {

            $rawCode = data_get(
                $data,
                'error.code'
            );

            $errorCode = is_numeric($rawCode)
                ? 'meta_' . $rawCode
                : 'http_' . $status;

            $transient = (bool) data_get(
                $data,
                'error.is_transient',
                false
            );

            // Hasil POST yang tidak pasti tidak boleh
            // langsung dicoba ulang.

            $uncertain = $method === 'POST'
                && (
                    $status >= 500
                    || $status === 408
                    || $status === 429
                    || $status < 400
                    || $transient
                    || ! is_numeric($rawCode)
                );

            throw new MetaApiException(
                $errorCode,
                'Meta API tidak dapat menyelesaikan permintaan.',
                $status,
                $uncertain
            );
        }

        return $data;
    }

    /**
     * Mengambil ID hasil response Meta.
     */
    public function requireId(
        array $response,
        string $field = 'id'
    ): string {

        $value = $response[$field] ?? null;

        if (
            ! is_string($value)
            && ! is_int($value)
        ) {

            throw new MetaApiException(
                'missing_response_id',
                'Meta tidak mengembalikan identitas hasil publikasi.',
                null,
                true
            );

        }

        $id = (string) $value;

        if (! preg_match(
            '/^[0-9]+(?:_[0-9]+)?$/',
            $id
        )) {

            throw new MetaApiException(
                'invalid_response_id',
                'Identitas hasil publikasi tidak valid.',
                null,
                true
            );

        }

        return $id;
    }
}
