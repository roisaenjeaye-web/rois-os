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

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'owner_chat_id' => env('TELEGRAM_OWNER_CHAT_ID'),
    ],

    'openrouter' => [
        'api_key' => env('OPENROUTER_API_KEY'),
        'model' => env('DEEPSEEK_MODEL', 'deepseek/deepseek-chat'),
        'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
    ],

    'deepseek' => [
        'api_key' => env('DEEPSEEK_API_KEY'),
        'base_url' => env('DEEPSEEK_BASE_URL', 'https://api.deepseek.com/v1'),
        'model' => env('DEEPSEEK_DIRECT_MODEL', 'deepseek-chat'),
    ],

    'rois' => [
        'cron_secret' => env('CRON_SECRET'),
        'campus_ics_url' => env('CAMPUS_ICS_URL'),
        'owner_username' => env('OWNER_USERNAME', 'rois'),
        'owner_password' => env('OWNER_PASSWORD', ''),
    ],

    'google_classroom' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'refresh_token' => env('GOOGLE_REFRESH_TOKEN'),
    ],

    'fonnte' => [
        'token' => env('FONNTE_TOKEN'),
        'owner_number' => env('WA_OWNER_NUMBER'),
        'morning_briefing' => filter_var(env('WA_MORNING_BRIEFING', false), FILTER_VALIDATE_BOOLEAN),
    ],

    'kingdom_jockey' => [
        'url' => env('KINGDOM_JOCKEY_URL'),
        'admin_url' => env('KINGDOM_JOCKEY_ADMIN_URL'),
        'webhook_secret' => env('KINGDOM_JOCKEY_WEBHOOK_SECRET'),
    ],


    'rok_db' => [
        'summary_url' => env('ROK_DB_SUMMARY_URL', ''),
        'secret' => env('ROK_DB_SECRET', ''),
    ],


    'rois_agent' => [
        'url' => env('ROIS_AGENT_URL', 'http://host.docker.internal:18091'),
        'secret' => env('ROIS_AGENT_SECRET', ''),
    ],
    'general' => [
        'ingest_token' => env('GENERAL_INGEST_TOKEN', ''),
        'internal_token' => env('ROIS_INTERNAL_TOKEN', ''),
        'webhook_secret' => env('ROIS_WEBHOOK_SECRET', ''),
    ],
    'internal_web1_url' => env('ROIS_INTERNAL_WEB1_URL', 'http://host.docker.internal:18081'),


    'sso' => [
        'shared_secret' => env('SSO_SHARED_SECRET', ''),
        'mapped_admin_email' => env('SSO_MAPPED_ADMIN_EMAIL', 'roisalif20@gmail.com'),
        'audience' => env('APP_SSO_AUDIENCE', 'rois-os'),
        'targets' => [
            'rok-db' => env('SSO_TARGET_ROK_DB_URL', 'http://31.58.231.46'),
            'email-aja' => env('SSO_TARGET_EMAIL_AJA_URL', 'https://email-aja.vercel.app'),
        ],
    ],

];
