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

    'midtrans' => [
        'serverKey' => env('MIDTRANS_SERVER_KEY'),
        'isProduction' => env('MIDTRANS_IS_PRODUCTION', false),
        'isSanitized' => env('MIDTRANS_IS_SANITIZED', true),
        'is3ds' => env('MIDTRANS_IS_3DS', true),
    ],

    'bsi' => [
        'base_url' => env('BSI_BASE_URL', 'https://billing-bpi-dev.maja.id'),
        'auth_url' => env('BSI_AUTH_URL', 'https://account.makaramas.com/auth/realms/bpi-dev/protocol/openid-connect/token'),
        'client_id' => env('BSI_CLIENT_ID'),
        'client_secret' => env('BSI_CLIENT_SECRET'),
        'username' => env('BSI_USERNAME'),
        'password' => env('BSI_PASSWORD'),
    ],

    'sync_target' => [
        'webhook_url' => env('SYNC_TARGET_WEBHOOK_URL'),
        'webhook_secret' => env('SYNC_TARGET_WEBHOOK_SECRET'),
    ],

];
