<?php

return [
    'webhook_secret' => env('OPENWA_WEBHOOK_SECRET'),
    'base_url' => env('OPENWA_BASE_URL', 'http://127.0.0.1:2785'),
    'api_key' => env('OPENWA_API_KEY'),
];
