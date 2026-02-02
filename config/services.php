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

    /*
    |--------------------------------------------------------------------------
    | MinIO Configuration
    |--------------------------------------------------------------------------
    |
    | Configuración del servicio de almacenamiento MinIO (S3-compatible)
    | 
    | CONFIGURACIÓN REQUERIDA:
    | 
    | Desarrollo local:
    | MINIO_ENDPOINT=http://localhost:9000
    | AWS_URL=http://localhost:9000
    | 
    | Docker Compose (mismo contenedor):
    | MINIO_ENDPOINT=http://minio:9000
    | AWS_URL=https://tudominio.com (URL pública de Laravel para proxy)
    | 
    | Servidor externo o MinIO público:
    | MINIO_ENDPOINT=http://minio:9000 (interno)
    | AWS_URL=https://minio.tudominio.com (público)
    |
    */
    'minio' => [
        'endpoint' => env('MINIO_ENDPOINT', env('AWS_ENDPOINT', 'http://localhost:9000')),
        'url' => env('MINIO_URL', env('AWS_URL', 'http://localhost:9000')),
        'bucket' => env('MINIO_BUCKET', env('AWS_BUCKET', 'actea')),
        'access_key' => env('MINIO_ACCESS_KEY', env('AWS_ACCESS_KEY_ID', 'actea_admin')),
        'secret_key' => env('MINIO_SECRET_KEY', env('AWS_SECRET_ACCESS_KEY', 'ActeaSecure2026!')),
        'region' => env('MINIO_REGION', env('AWS_DEFAULT_REGION', 'us-east-1')),
    ],

];
