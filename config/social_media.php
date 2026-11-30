
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | GEMINI AI CAPTION GENERATOR
    |--------------------------------------------------------------------------
    */

    'gemini' => [

        'enabled' => env(
            'GEMINI_ENABLED',
            false
        ),

        'api_key' => env(
            'GEMINI_API_KEY'
        ),

        'model' => env(
            'GEMINI_MODEL',
            'gemini-2.5-flash-lite'
        ),

        'free_tier_confirmed' => env(
            'GEMINI_FREE_TIER_CONFIRMED',
            false
        ),

        'daily_limit' => (int) env(
            'GEMINI_DAILY_LIMIT',
            10
        ),

        'timeout' => 25,

        'max_output_tokens' => 2048,

    ],

    /*
    |--------------------------------------------------------------------------
    | META GRAPH API
    |--------------------------------------------------------------------------
    */

    'meta' => [

        'base_url' =>
            'https://graph.facebook.com',

        'version' => env(
            'META_GRAPH_API_VERSION',
            'v27.0'
        ),

        'app_id' => env(
            'META_APP_ID'
        ),

        'page_access_token' => env(
            'META_PAGE_ACCESS_TOKEN'
        ),

        'connect_timeout' => 10,

        'timeout' => 30,

        'facebook' => [

            'page_id' => env(
                'META_FACEBOOK_PAGE_ID'
            ),

            'page_name' => env(
                'META_FACEBOOK_PAGE_NAME',
                'BATANI'
            ),

        ],

        'instagram' => [

            'account_id' => env(
                'META_INSTAGRAM_ACCOUNT_ID'
            ),

            'username' => env(
                'META_INSTAGRAM_USERNAME'
            ),

        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | SOCIAL MEDIA PUBLISHING
    |--------------------------------------------------------------------------
    */

    'publishing' => [

        'enabled' => env(
            'SOCIAL_MEDIA_PUBLISHING_ENABLED',
            false
        ),

        'platforms' => [
            'facebook',
            'instagram',
        ],

    ],

];
