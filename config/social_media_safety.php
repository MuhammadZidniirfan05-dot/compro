<?php

return [

    // Batas awal persetujuan publikasi.
    'approval_not_before' => env(
        'SOCIAL_MEDIA_APPROVAL_NOT_BEFORE'
    ),

    // Mode pengujian khusus lingkungan lokal.
    'local_test_enabled' => env(
        'SOCIAL_MEDIA_LOCAL_TEST_ENABLED',
        false
    ),

    // Alamat HTTPS publik untuk gambar pengujian.
    'public_media_url' => env(
        'SOCIAL_MEDIA_PUBLIC_MEDIA_URL'
    ),

    // Membatasi pengujian pada satu berita.
    'local_test_news_id' => env(
        'SOCIAL_MEDIA_LOCAL_TEST_NEWS_ID'
    ),

    // Membatasi gambar yang boleh dikirim.
    'local_test_generated_path' => env(
        'SOCIAL_MEDIA_LOCAL_TEST_GENERATED_PATH'
    ),

];
