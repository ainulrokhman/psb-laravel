<?php

return [
    /*
    |--------------------------------------------------------------------------
    | WhatsApp API Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for WhatsApp API integration (go-whatsapp-web-multidevice)
    | API Version: v8.x — Multi-device support
    |
    */

    'api_url' => env('WHATSAPP_API_URL', 'http://103.160.37.60:3000'),
    'timeout' => env('WHATSAPP_TIMEOUT', 30),
    'retry_attempts' => env('WHATSAPP_RETRY_ATTEMPTS', 3),
    'retry_delay' => env('WHATSAPP_RETRY_DELAY', 1000), // milliseconds

    // Authentication
    'username' => env('WHATSAPP_USERNAME'),
    'password' => env('WHATSAPP_PASSWORD'),
    'auth_type' => env('WHATSAPP_AUTH_TYPE', 'basic'), // basic, bearer, none

    // Multi-device support (required for API v8+)
    // Set WHATSAPP_DEVICE_ID to the device ID registered in your go-whatsapp server
    // Leave empty to use the default/first device
    'device_id' => env('WHATSAPP_DEVICE_ID', ''),
];
