<?php

return [
    // Bootstrap credentials are deployment secrets, not public defaults.
    'name' => env('DAR_OWNER_NAME', 'مدير دار الكردي'),
    'username' => env('DAR_OWNER_USERNAME', 'admin'),
    'email' => env('DAR_OWNER_EMAIL'),
    'password' => env('DAR_OWNER_PASSWORD'),
    // A SHA-256 digest of an independently generated 32-byte random setup key.
    // Missing or invalid digest disables the web setup entirely.
    'setup_key_hash' => env('DAR_SETUP_KEY_HASH'),
];
