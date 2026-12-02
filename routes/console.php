<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
// Pemeriksaan berkala koneksi akun media sosial.

\Illuminate\Support\Facades\Schedule::command(
    'social-media:verify-accounts'
)
    ->everyFiveMinutes()
    ->withoutOverlapping(10)
    ->when(
        fn (): bool => (bool) config(
            'social_media.publishing.enabled',
            false
        )
    );

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| SOCIAL MEDIA AUTOMATIC PUBLISHING
|--------------------------------------------------------------------------
*/

Schedule::command('social-media:dispatch')
    ->everyMinute()
    ->withoutOverlapping(5);
    // Pemeriksaan otomatis permalink media sosial.

\Illuminate\Support\Facades\Schedule::command(
    'social-media:refresh-permalinks'
)
    ->everyFifteenMinutes()
    ->withoutOverlapping(10)
    ->when(
        fn (): bool => (bool) config(
            'social_media.publishing.enabled',
            false
        )
    );