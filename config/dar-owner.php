<?php

return [
    // Bootstrap credentials are deployment secrets, not public defaults.
    'name' => env('DAR_OWNER_NAME', 'مدير دار الكردي'),
    'username' => env('DAR_OWNER_USERNAME', 'admin'),
    'email' => env('DAR_OWNER_EMAIL'),
    'password' => env('DAR_OWNER_PASSWORD'),
];
