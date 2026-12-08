<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'developer_api' => [
        'rate_limit_per_minute' => env('DEVELOPER_API_RATE_LIMIT_PER_MINUTE', 120),
    ],

    'moyasar' => [
        'class' => App\Services\MoyasarService::class,
    ],

    // Text-to-speech voices to compare with OpenAI for the widget's voice calls.
    'elevenlabs' => [
        'key' => env('ELEVENLABS_API_KEY'),
        'model' => env('ELEVENLABS_TTS_MODEL', 'eleven_multilingual_v2'),
    ],
    // Botzo's app on the Salla app store. The secrets live only in .env.
    'salla' => [
        'client_id' => env('SALLA_CLIENT_ID'),
        'client_secret' => env('SALLA_CLIENT_SECRET'),
        'webhook_secret' => env('SALLA_WEBHOOK_SECRET'),
        'token_url' => env('SALLA_TOKEN_URL', 'https://accounts.salla.sa/oauth2/token'),
        'user_info_url' => env('SALLA_USER_INFO_URL', 'https://accounts.salla.sa/oauth2/user/info'),
        'api_url' => env('SALLA_API_URL', 'https://api.salla.dev/admin/v2'),
        'app_id' => env('SALLA_APP_ID'),
        // Where the /salla page sends merchants to install; empty builds it from app_id.
        'app_store_url' => env('SALLA_APP_STORE_URL', ''),
        // Until Salla approves the listing, /salla says "coming soon" instead of "install".
        'listed' => (bool) env('SALLA_APP_LISTED', false),
        // The Salla test store whose real products and assistant power the live demo on /salla.
        'demo_merchant_id' => env('SALLA_DEMO_MERCHANT_ID'),
        'demo_domains' => ['botzo.sa', 'botzo.net'],
        'introspect_url' => env('SALLA_INTROSPECT_URL', 'https://api.salla.dev/exchange-authority/v1/introspect'),
    ],
];
