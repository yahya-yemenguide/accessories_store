<?php

return [
    // The initial administrator chooses their credentials in the protected setup.
    // SHA-256 digest of a unique random setup key; empty disables setup.
    'setup_key_hash' => env('DAR_SETUP_KEY_HASH'),
];
