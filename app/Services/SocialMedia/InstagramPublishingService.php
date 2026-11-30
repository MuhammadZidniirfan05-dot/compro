<?php

namespace App\Services\SocialMedia;

use App\Models\SocialMediaPublication;

class InstagramPublishingService
{
    public function __construct(
        private readonly MetaApiClient $client,
        private readonly PublishingMediaService $media
    ) {
    }

    /**
     * Membuat media container Instagram.
     */
    public function createContainer(
        SocialMediaPublication $publication
    ): string {

        $account = $this->media->assertReady(
            $publication,
            'instagram'
        );

        // Jangan membuat container baru
        // jika container sebelumnya tersedia.

        if (filled(
            $publication->external_container_id
        )) {

            return $this->client->requireId([
                'id' =>
                    $publication->external_container_id,
            ]);

        }

        $imageUrl = $this->media->imageUrl(
            $publication,
            'instagram'
        );

        $accountId = (string)
            $account->external_account_id;

        $response = $this->client->post(
            $accountId . '/media',
            (string) $account->access_token,
            [
                'image_url' => $imageUrl,

                'caption' => trim(
                    (string) $publication->caption
                ),
            ]
        );

        return $this->client->requireId(
            $response
        );
    }

    /**
     * Memeriksa status media container.
     */
    public function containerStatus(
        SocialMediaPublication $publication
    ): string {

        $account = $this->media->assertReady(
            $publication,
            'instagram'
        );

        $containerId = $this->getContainerId(
            $publication
        );

        $response = $this->client->get(
            $containerId,
            (string) $account->access_token,
            [
                'fields' => 'status_code,status',
            ]
        );

        $status = strtoupper(
            (string) (
                $response['status_code'] ?? ''
            )
        );

        if (! in_array(
            $status,
            [
                'IN_PROGRESS',
                'FINISHED',
                'ERROR',
                'EXPIRED',
                'PUBLISHED',
            ],
            true
        )) {

            throw new MetaApiException(
                'unknown_container_status',
                'Status container Instagram tidak diketahui.',
                null,
                true
            );

        }

        return $status;
    }

    /**
     * Memublikasikan container Instagram
     * yang sudah selesai diproses.
     */
    public function publish(
        SocialMediaPublication $publication
    ): array {

        $account = $this->media->assertReady(
            $publication,
            'instagram'
        );

        $containerId = $this->getContainerId(
            $publication
        );

        $status = $this->containerStatus(
            $publication
        );

        if ($status === 'PUBLISHED') {

            throw new MetaApiException(
                'container_already_published',
                'Container sudah diterbitkan. Verifikasi posting sebelum melakukan pengiriman ulang.',
                null,
                true
            );

        }

        if ($status === 'IN_PROGRESS') {

            throw new MetaApiException(
                'container_not_ready',
                'Media Instagram masih diproses.'
            );

        }

        if (
            $status === 'ERROR'
            || $status === 'EXPIRED'
        ) {

            throw new MetaApiException(
                'container_' . strtolower($status),
                'Container Instagram tidak dapat diterbitkan.'
            );

        }

        if ($status !== 'FINISHED') {

            throw new MetaApiException(
                'container_not_ready',
                'Container belum siap dipublikasikan.'
            );

        }

        // Publikasikan container yang sudah valid.

        $response = $this->client->post(
            $account->external_account_id
                . '/media_publish',

            (string) $account->access_token,

            [
                'creation_id' => $containerId,
            ]
        );

        $postId = $this->client->requireId(
            $response
        );

        return [

            'platform' => 'instagram',

            'status' => 'published',

            'external_container_id' =>
                $containerId,

            'external_post_id' =>
                $postId,

            'external_post_url' => null,

        ];
    }

    /**
     * Mengambil identitas container yang
     * sudah disimpan di database.
     */
    private function getContainerId(
        SocialMediaPublication $publication
    ): string {

        $containerId = (string)
            $publication->external_container_id;

        if (! preg_match(
            '/^[0-9]+$/',
            $containerId
        )) {

            throw new MetaApiException(
                'missing_container_id',
                'Instagram Container ID belum tersedia.'
            );

        }

        return $containerId;
    }
}
