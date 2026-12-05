<?php

return [

    'http' => [
        'ca_bundle' => env('HTTP_CA_BUNDLE'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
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

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite',
    ],

    'gee' => [
        'project_id' => env('GEE_PROJECT_ID'),
        'service_account_json' => env('GEE_SERVICE_ACCOUNT_JSON'),
        'access_token' => env('GEE_ACCESS_TOKEN'),
    ],

    'field_geocoding' => [
        'url' => env('FIELD_GEOCODING_URL', 'https://photon.komoot.io/api/'),
    ],

    'copernicus' => [
        'client_id' => env('COPERNICUS_CLIENT_ID'),
        'client_secret' => env('COPERNICUS_CLIENT_SECRET'),
    ],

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

];
