<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    /*
    |--------------------------------------------------------------------------
    | Firebase Cloud Messaging (pushes to the team's dashboard app)
    |--------------------------------------------------------------------------
    | Absolute path (or a path inside the project) to the service-account JSON from the Firebase console. Locally it
    | lives outside the project in ~/baianati-secrets/theline; it is never committed. Empty path: pushes are off.
    | The channel and sound names must match the app (app/lib/config.dart).
    */
    'fcm' => [
        'credentials' => env('FIREBASE_CREDENTIALS'),
        'android_channel' => 'theline_orders',
        'sound' => 'theline_alarm',
        // Each alert type has its own Android channel and sound (protocol Step 8); the app creates them.
        'channels' => [
            'new_order' => 'theline_orders',
            'waiter_call' => 'theline_waiter',
        ],
    ],

];
