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

    /*
    |--------------------------------------------------------------------------
    | LibreTranslate Configuration
    |--------------------------------------------------------------------------
    |
    | URL del servicio de traducción LibreTranslate
    | 
    | CONFIGURACIÓN REQUERIDA:
    | Cuando despliegues el contenedor Docker de LibreTranslate, actualiza .env:
    | 
    | Desarrollo local:
    | LIBRETRANSLATE_URL=http://localhost:5000
    | 
    | Docker Compose (mismo contenedor):
    | LIBRETRANSLATE_URL=http://libretranslate:5000
    | 
    | Servidor externo:
    | LIBRETRANSLATE_URL=https://tu-servidor.com:5000
    |
    */
    'libretranslate' => [
        'url' => env('LIBRETRANSLATE_URL', 'http://localhost:5000'),
    ],

];
