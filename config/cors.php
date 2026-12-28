<?php

return [
    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'capacitor://localhost',
        'ionic://localhost',
        'https://localhost',
        'http://localhost',
        'http://localhost:5173',
        'http://127.0.0.1:5173',
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => [
        'Accept',
        'Authorization',
        'Content-Type',
        'Origin',
        'X-Requested-With',
        'X-Device-Name',
        'X-Device-Platform',
        'X-Share-Unlock',
    ],

    'exposed_headers' => [
        'Content-Disposition',
        'Content-Length',
        'Content-Range',
    ],

    'max_age' => 86400,

    'supports_credentials' => false,
];
