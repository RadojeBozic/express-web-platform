<?php

return [
    'confirmation_minutes' => 1440,
    'resend_seconds' => 300,
    // Used for absolute signed links, independently of the requesting Host header.
    'url' => env('NEWSLETTER_URL', env('APP_URL', 'http://localhost')),
    'frontend_url' => env('NEWSLETTER_FRONTEND_URL', env('APP_URL', 'http://localhost')),
];
