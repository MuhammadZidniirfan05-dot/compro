<?php

namespace App\Services\SocialMedia;

use App\Models\SocialMediaPublication;

class FacebookPublishingService
{
    public function __construct(
        private readonly MetaApiClient $client,
        private readonly PublishingMediaService $media
    ) {
    }

    /**
     * Memublikasikan konten ke Facebook Page.
     */
    public function publish(
        SocialMediaPublication $publication
    ): array {

        $account = $this->media->assertReady(
            $publication,
            'facebook'
        );

        $pageId = (string)
            $account->external_account_id;

        $accessToken = (string)
            $account->access_token;

        $caption = trim(
            (string) $publication->caption
        );

        // Publikasi gambar dan caption.

        if (filled($publication->media_path)) {

            $imageUrl = $this->media->imageUrl(
                $publication,
                'facebook'
            );

            $response = $this->client->post(
                $pageId . '/photos',
                $accessToken,
                [
                    'url' => $imageUrl,

                    'caption' => $caption,

                    'published' => 'true',
                ]
            );

            $photoId = $this->client->requireId(
                $response
            );

            // Meta dapat mengembalikan ID foto
            // sekaligus ID postingan Page.

            $hasPostId = filled(
                $response['post_id'] ?? null
            );

            $postId = $hasPostId
                ? $this->client->requireId(
                    $response,
                    'post_id'
                )
                : $photoId;

            return [

                'platform' => 'facebook',

                'status' => 'published',

                'external_post_id' => $postId,

                'external_photo_id' => $photoId,

                'external_id_type' => $hasPostId
                    ? 'post'
                    : 'photo',

                'external_post_url' => null,

            ];
        }

        // Publikasi teks dan tautan website.

        $parameters = [
            'message' => $caption,
            'published' => 'true',
        ];

        if (filled($publication->source_url)) {

            $parameters['link'] =
                $publication->source_url;

        }

        $response = $this->client->post(
            $pageId . '/feed',
            $accessToken,
            $parameters
        );

        return [

            'platform' => 'facebook',

            'status' => 'published',

            'external_post_id' =>
                $this->client->requireId(
                    $response
                ),

            'external_photo_id' => null,

            'external_id_type' => 'post',

            'external_post_url' => null,

        ];
    }
}
