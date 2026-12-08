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

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Razorpay (decision D3). Keys only from .env, never from code; RAZORPAY_* is removed
    // from the mobile bundle (config/nativephp.php cleanup_env_keys).
    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
        'base_url' => env('RAZORPAY_BASE_URL', 'https://api.razorpay.com/v1'),
        'timeout' => (int) env('RAZORPAY_TIMEOUT', 15),
    ],

    // Fake gateway for tests and local development (SHOP_PAYMENT_GATEWAY=fake). Moves no money.
    'fake_gateway' => [
        'key_id' => 'fake_key',
        'key_secret' => env('FAKE_GATEWAY_SECRET', 'fake-gateway-secret'),
        'webhook_secret' => env('FAKE_GATEWAY_WEBHOOK_SECRET', 'fake-webhook-secret'),
    ],

    // Central API consumed by the NativePHP mobile app. MOBILE_API_BASE_URL must be
    // set for device builds: the NativePHP shell overrides APP_URL to 127.0.0.1.
    'mobile_api' => [
        'url' => env('MOBILE_API_BASE_URL', env('APP_URL', 'http://localhost')),
        // Same API reached without leaving the host (browser previews of /app).
        'internal_url' => env('MOBILE_API_INTERNAL_URL'),
    ],

    // Free stock photos for the development demo catalogue (catalog:demo-photos, D15).
    'pixabay' => [
        'key' => env('PIXABAY_API_KEY'),
    ],

];
