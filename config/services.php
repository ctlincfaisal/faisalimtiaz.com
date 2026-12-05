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

    'gemini' => [
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'models' => [
            'gemini-3.5-flash-lite' => 'Gemini 3.5 Flash-Lite — recommended for new/free projects',
            'gemini-3.8-flash' => 'Gemini 3.8 Flash — stable',
            'gemini-flash-latest' => 'Gemini Flash Latest — rolling alias',
        ],
        'public_id' => env('GEMINI_CHATBOT_PUBLIC_ID'),
        'daily_request_limit' => (int) env('AI_CHATBOT_DAILY_REQUEST_LIMIT', 100),
        'limits' => [
            'global_per_minute' => (int) env('AI_CHATBOT_GLOBAL_PER_MINUTE', 60),
            'visitor_per_minute' => (int) env('AI_CHATBOT_VISITOR_PER_MINUTE', 10),
            'chatbot_per_minute' => (int) env('AI_CHATBOT_PER_CHATBOT_PER_MINUTE', 30),
            'owner_per_minute' => (int) env('AI_CHATBOT_OWNER_PER_MINUTE', 120),
        ],
    ],

];
