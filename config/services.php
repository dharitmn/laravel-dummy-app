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

    // Central API consumed by the NativePHP mobile app. MOBILE_API_BASE_URL must be
    // set for device builds: the NativePHP shell overrides APP_URL to 127.0.0.1.
    'mobile_api' => [
        'url' => env('MOBILE_API_BASE_URL', env('APP_URL', 'http://localhost')),
        // Same API reached without leaving the host (browser previews of /mobile).
        'internal_url' => env('MOBILE_API_INTERNAL_URL'),
    ],

];
