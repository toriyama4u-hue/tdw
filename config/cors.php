<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Restrictive by default. Set CORS_ALLOWED_ORIGINS in .env to a comma-
    | separated list of allowed origins (including scheme and port).
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    // Allow origins from environment variable or default development origins
    'allowed_origins' => array_filter(array_map('trim', explode(',', env('CORS_ALLOWED_ORIGINS',
        'http://localhost:3000,http://localhost:8080,http://127.0.0.1:8000,http://localhost:8000,capacitor://localhost,file://'
    )))),

    'allowed_origins_patterns' => [
        '/^capacitor:\/\/.*/', // For Capacitor apps
        '/^file:\/\/.*/',     // For file protocol (mobile apps)
    ],

    'allowed_headers' => [
        '*',
        'Authorization',
        'X-Requested-With',
        'Content-Type',
        'Accept',
        'Origin',
        'Access-Control-Request-Method',
        'Access-Control-Request-Headers',
    ],

    'exposed_headers' => [
        'Authorization',
    ],

    'max_age' => 3600,

    'supports_credentials' => true,

];
