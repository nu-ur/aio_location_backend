<?php

return [

    // Which routes should have CORS headers applied
    'paths' => ['api/*' , ' sanctum/csrf-cookie'],

    // Allowed HTTP methods
    'allowed_methods' => ['*'],

    // Allowed origins — your React frontend
    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    // Allowed request headers
    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // Allow cookies/credentials (not needed for token auth, kept false)
    'supports_credentials' => false,

];
