<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SOCIAL MEDIA PRODUCTION SAFETY
    |--------------------------------------------------------------------------
    */

    // Persetujuan sebelum tanggal ini tidak berlaku.
    // Format UTC: YYYY-MM-DDTHH:MM:SSZ
    // Wajib ditentukan sebelum aktivasi produksi.

    'approval_not_before' => env(
        'SOCIAL_MEDIA_APPROVAL_NOT_BEFORE'
    ),

];
