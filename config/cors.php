<?php

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE'],
    // Only the SPA's own origins. Comma-separated, no wildcard.
    'allowed_origins' => array_values(array_filter(explode(',', (string) env('FRONTEND_URL', 'http://localhost:5190')))),
    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type'],
    'exposed_headers' => ['Content-Disposition'],
    'max_age' => 3600,
    'supports_credentials' => false,
];
