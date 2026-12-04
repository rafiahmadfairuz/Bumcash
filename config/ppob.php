<?php

return [
    'driver' => env('PPOB_DRIVER', 'sandbox'),
    'default_margin' => (float) env('PPOB_DEFAULT_MARGIN', 500),
    'timeout' => (int) env('PPOB_TIMEOUT', 15),

    'digiflazz' => [
        'username' => env('DIGIFLAZZ_USERNAME', ''),
        'api_key' => env('DIGIFLAZZ_API_KEY', ''),
        'base_url' => env('DIGIFLAZZ_BASE_URL', 'https://api.digiflazz.com/v1'),
        'testing' => filter_var(env('DIGIFLAZZ_TESTING', true), FILTER_VALIDATE_BOOL),
    ],
];
