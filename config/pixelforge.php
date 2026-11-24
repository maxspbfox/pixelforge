<?php

return [
    'api_key' => env('PIXELFORGE_API_KEY'),
    'url' => env('PIXELFORGE_URL'),
    'webhook_secret' => env('PIXELFORGE_WEBHOOK_SECRET'),
    'limit' => env('PIXELFORGE_PAGINATION_LIMIT', 20),
];
