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
    // Google Maps for delivery (protocol Step 8): a browser key (Maps JavaScript API and Places API (New), limited to
    // the site's address) and a server key (Routes API, limited to the server). Both empty: everything still works,
    // and distances are straight-line estimates. From this shop's own Google Cloud project; never a key from a saved page.
    'google_maps' => [
        'browser_key' => env('GOOGLE_MAPS_BROWSER_KEY', ''),
        'server_key' => env('GOOGLE_MAPS_SERVER_KEY', ''),
    ],

    'fcm' => [
        'credentials' => env('FIREBASE_CREDENTIALS'),
        'android_channel' => 'theline_orders',
        'sound' => 'theline_alarm',
        // Each alert type has its own Android channel and sound (protocol Step 8); the app creates them.
        'channels' => [
            'new_order' => 'theline_orders',
            'waiter_call' => 'theline_waiter',
            // No sound: it replaces the order's loud notification
            'order_withdrawn' => 'theline_quiet',
            // Owners only: a customer's new message or rating, one short soft sound (docs/tools/make-inbox-sound.py)
            'new_message' => 'theline_inbox',
            'new_rating' => 'theline_inbox',
        ],
    ],

    // Customers' order notifications (protocol Step 10, item 30): the site's own keys, made by `php artisan push:keys`
    'webpush' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        // Who the push services may contact; empty = mailto: the shop's email (config/shop.php)
        'subject' => env('VAPID_SUBJECT'),
    ],

];
