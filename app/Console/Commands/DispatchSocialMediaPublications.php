<?php

namespace App\Console\Commands;

use App\Jobs\PublishSocialMediaPublication;
use App\Models\SocialMediaPublication;
use App\Services\SocialMedia\SocialMediaPublishingService;
use Illuminate\Console\Command;

class DispatchSocialMediaPublications extends Command
{
    /**
     * Nama Artisan Command.
     */
    protected $signature =
        'social-media:dispatch';

    /**
     * Deskripsi Artisan Command.
     */
    protected $description =
        'Memasukkan publikasi media sosial yang jatuh tempo ke antrean.';

    /**
     * Menjalankan penjadwalan distribusi.
     */
    public function handle(
        SocialMediaPublishingService $service
    ): int {

        if (! config(
            'social_media.publishing.enabled'
        )) {

            $this->info(
                'Publikasi media sosial masih dinonaktifkan.'
            );

            return self::SUCCESS;
        }

        // Memulihkan status worker yang terhenti.

        $recovered = $service
            ->recoverInterrupted();

        // Mengambil publikasi yang siap diproses.

        $publicationIds =
            SocialMediaPublication::query()

                ->due()

                ->whereNotNull('approved_by')

                ->where(function ($query) {

                    $query
                        ->whereNull('next_retry_at')

                        ->orWhere(
                            'next_retry_at',
                            '<=',
                            now()
                        );

                })

                ->orderBy('scheduled_at')

                ->orderBy('id')

                ->limit(50)

                ->pluck('id');

        // Memasukkan kandidat ke antrean database.

        foreach (
            $publicationIds
            as $publicationId
        ) {

            PublishSocialMediaPublication::dispatch(
                (int) $publicationId
            );

        }

        $this->info(
            'Jumlah kandidat publikasi: '
            . $publicationIds->count()
        );

        $this->info(
            'Distribusi yang membutuhkan verifikasi: '
            . $recovered
        );

        return self::SUCCESS;
    }
}
