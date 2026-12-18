<?php

return [
    // Existing prices are always stored and charged in YER; choose their actual market.
    'price_market' => env('DAR_PRICE_MARKET', 'north'),
    'rates' => [
        'url' => env('DAR_RATES_URL'),
        'token' => env('DAR_RATES_TOKEN'),
        'max_age_hours' => 48,
    ],
    'drive' => [
        'enabled' => env('DAR_DRIVE_ENABLED', false),
        'client_id' => env('DAR_DRIVE_CLIENT_ID'),
        'client_secret' => env('DAR_DRIVE_CLIENT_SECRET'),
        'refresh_token' => env('DAR_DRIVE_REFRESH_TOKEN'),
        'folder_id' => env('DAR_DRIVE_FOLDER_ID'),
    ],
];
