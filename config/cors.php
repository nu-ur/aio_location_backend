<?php

return [

    // Which routes should have CORS headers applied
    'paths' => ['api/*'],

    // Allowed HTTP methods
    'allowed_methods' => ['*'],

    // Allowed origins — your React frontend
    'allowed_origins' => ['http://localhost:3000', 'http://localhost:5173', 'http://localhost:5174' ,'http://localhost:3001'],

    'allowed_origins_patterns' => [],

    // Allowed request headers
    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // Allow cookies/credentials (not needed for token auth, kept false)
    'supports_credentials' => false,

];
