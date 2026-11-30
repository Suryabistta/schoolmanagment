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

    // Firebase Cloud Messaging (HTTP v1) for app push notifications.
    // FCM_CREDENTIALS: path to the service-account JSON, outside public/ (e.g. storage/app/private/firebase.json).
    'fcm' => [
        'credentials' => env('FCM_CREDENTIALS'),
    ],

    // SMS broadcasts from the admin "Compose SMS" page: the most one school may queue per day,
    // so a mistake cannot run up a large SMS bill. Automatic alerts (absence, fee reminders) don't count.
    // Class teachers also have their own daily limit, so one of them cannot use up the school's; school admins have only the school's.
    'sms' => [
        'daily_broadcast_limit' => (int) env('SMS_DAILY_BROADCAST_LIMIT', 5000),
        'daily_sender_limit' => (int) env('SMS_DAILY_SENDER_LIMIT', 300),
    ],

];
