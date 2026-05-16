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
        'token' => env('POSTMARK_TOKEN'),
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



        // ==========================================
    // FNDS - News APIs
    // ==========================================
    'gnews' => [
        'key' => env('GNEWS_API_KEY'),
    ],

    'newsapi' => [
        'key' => env('NEWSAPI_KEY'),
    ],

    'google_search' => [
    'api_key' => env('GOOGLE_SEARCH_API_KEY'),
    'cx' => env('GOOGLE_SEARCH_CX'),
    ],

    'brave_search' => [
    'key' => env('BRAVE_SEARCH_API_KEY'),
    ],

    'newsdataio' => [
        'key' => env('NEWSDATAIO_API_KEY'),
    ],
    'currents' => [
    'key' => env('CURRENTS_API_KEY'),
    ],

    'thenewsapi' => [
        'key' => env('THENEWSAPI_KEY'),
    ],

    'google_fact_check' => [
        'key' => env('GOOGLE_FACT_CHECK_API_KEY'),
    ],

    'mediastack' => [
        'key' => env('MEDIASTACK_API_KEY'),
    ],
    'gemini' => [
    'key' => env('GEMINI_API_KEY'),
],
'groq' => [
    'key' => env('GROQ_API_KEY'),
],
'slack' => [
    'webhook_url' => env('SLACK_WEBHOOK_URL'),
],

    'local_model' => [
        'url' => env('LOCAL_MODEL_URL', 'http://127.0.0.1:5000'),
    ],
    
];