
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | META TOKEN LIFECYCLE
    |--------------------------------------------------------------------------
    */

    'app_secret' => env('META_APP_SECRET'),

    // Pemeriksaan rutin setiap 60 menit.
    'verification_interval_minutes' => 60,

    // Pemeriksaan ulang setelah gangguan sementara.
    'retry_interval_minutes' => 5,

    // Batas usia verifikasi untuk pengiriman.
    'max_verification_age_minutes' => 120,

    // Batas waktu request pemeriksaan token.
    'timeout' => 10,

];
