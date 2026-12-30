<?php

return [

    // Live exam emails: only the 1-hour reminder by default, to stay inside the free mail accounts' daily limits.
    'live_exam' => [
        'confirmation_email' => (bool) env('LIVE_EXAM_CONFIRMATION_EMAIL', false),
        'result_email' => (bool) env('LIVE_EXAM_RESULT_EMAIL', false),
    ],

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

    /*
     * Pro by bKash Send Money: the number students pay to, the price for one period, and the token the admin's phone
     * adds when it forwards bKash SMS to /api/v1/bkash-sms.
     */
    'bkash' => [
        'number' => env('BKASH_NUMBER', '01978675507'),
        // PRO_PRICE is the launch price until the end of PRO_LAUNCH_UNTIL; from the next day Pro costs PRO_REGULAR_PRICE.
        'price' => (int) env('PRO_PRICE', 99),
        'regular_price' => (int) env('PRO_REGULAR_PRICE', 149),
        'launch_until' => env('PRO_LAUNCH_UNTIL', '2027-01-31'),
        'days' => (int) env('PRO_DAYS', 30),
        // One payment gives Pro until this day (the end of the 52nd BCS). Empty or past: each payment adds PRO_DAYS.
        'until' => env('PRO_UNTIL', '2027-12-31'),
        'sms_token' => env('BKASH_SMS_TOKEN'),
        // A short video of paying for Pro (an .mp4 address or a YouTube link), shown on the Pro page when set.
        'video' => env('PRO_VIDEO_URL'),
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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        // Admin media kit: an OAuth client (redirect URI https://<site>/admin/google/callback), connected once from the page …
        'media_kit_client_id' => env('GOOGLE_MEDIA_KIT_CLIENT_ID'),
        'media_kit_client_secret' => env('GOOGLE_MEDIA_KIT_CLIENT_SECRET'),
        // … or a service account key (path to the JSON file, or the JSON itself).
        'service_account' => env('GOOGLE_SERVICE_ACCOUNT'),
        // e.g. sc-domain:bd3schools.com or https://bd3schools.com/
        'search_console_site' => env('GOOGLE_SEARCH_CONSOLE_SITE'),
        // GA4 property ID (numbers only), from Admin → Property details.
        'analytics_property' => env('GOOGLE_ANALYTICS_PROPERTY'),
    ],

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.8-flash'),
        // Tried in order when the main model is busy or retired (comma-separated).
        'fallback_models' => env('GEMINI_FALLBACK_MODELS', 'gemini-3.6-flash,gemini-3.5-flash-lite'),
    ],

    // Instant crawl requests to Bing, Yandex and the other IndexNow engines. Off until the key is set.
    'indexnow' => [
        'key' => env('INDEXNOW_KEY'),
        'endpoint' => env('INDEXNOW_ENDPOINT', 'https://api.indexnow.org/indexnow'),
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
    ],

    // Web push notifications (VAPID keys: php artisan push:vapid). Off until both keys are set.
    'webpush' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', 'mailto:bd3schools@gmail.com'),
    ],

];
