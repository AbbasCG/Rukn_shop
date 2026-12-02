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

    'whatsapp' => [
        'number' => env('WHATSAPP_NUMBER'),
    ],

    // Online payments (iDEAL, cards, Bancontact…). Use a test_ key until the
    // shop is live; the methods offered are those enabled in the Mollie dashboard.
    'mollie' => [
        'key' => env('MOLLIE_KEY'),
        'api_url' => env('MOLLIE_API_URL', 'https://api.mollie.com/v2'),
    ],

    // Claude (Anthropic) for the AI helpers in the admin panel, such as the
    // product writer. Without a key the AI buttons are hidden.
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
        // Most AI requests the whole admin panel may make per day (cost guard).
        'daily_limit' => (int) env('AI_DAILY_LIMIT', 60),
        // The shop's chat assistant has its own budget (customers use it, not staff).
        'chat_daily_limit' => (int) env('AI_CHAT_DAILY_LIMIT', 200),
    ],

];
