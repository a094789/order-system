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

    // 朝陽科技大學單一登入：APP_NAME 與 GUID 都填了才會啟用
    'cyut' => [
        'url' => env('CYUT_SSO_URL', 'https://auth2.cyut.edu.tw'),
        'app_name' => env('CYUT_APP_NAME'),
        'guid' => env('CYUT_SSO_GUID'), // 等同密碼，只能放在 .env
        'allowed_units' => env('CYUT_ALLOWED_UNITS', 'AW0'), // 可登入的一級單位（ColNo），多個用逗號分隔
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
