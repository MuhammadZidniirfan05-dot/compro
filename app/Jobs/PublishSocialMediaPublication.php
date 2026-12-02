<?php

namespace App\Jobs;

use App\Services\SocialMedia\SocialMediaPublishingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class PublishSocialMediaPublication implements
    ShouldQueue,
    ShouldBeUnique
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Tidak melakukan retry otomatis.
     */
    public int $tries = 1;

    /**
     * Batas waktu pemrosesan job.
     */
    public int $timeout = 150;

    /**
     * Masa berlaku penguncian job unik.
     */
    public int $uniqueFor = 600;

    public function __construct(
        public int $publicationId
    ) {

        $this->onConnection('database');

        $this->onQueue('social-media');

    }

    /**
     * Identitas unik setiap job.
     */
    public function uniqueId(): string
    {
        return 'social-media-publication:'
            . $this->publicationId;
    }

    /**
     * Menggunakan database untuk penguncian.
     */
    public function uniqueVia(): Repository
    {
        return Cache::store('database');
    }

    /**
     * Menjalankan proses publikasi.
     */
    public function handle(
        SocialMediaPublishingService $service
    ): void {

        if (! config(
            'social_media.publishing.enabled'
        )) {
            return;
        }

        $service->process(
            $this->publicationId
        );
    }
}
