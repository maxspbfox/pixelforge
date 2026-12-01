<?php

return [
    'api_key' => env('PIXELFORGE_API_KEY'),
    'url' => env('PIXELFORGE_URL'),
    'webhook_secret' => env('PIXELFORGE_WEBHOOK_SECRET'),
    'limit' => env('PIXELFORGE_PAGINATION_LIMIT', 20),
    'markup_percentage' => env('PIXELFORGE_MARKUP_PERCENTAGE', 25),
    'submit_retry_minutes' => (int) env('PIXELFORGE_SUBMIT_RETRY_MINUTES', 30),
    'lost_margin_minutes' => (int) env('PIXELFORGE_LOST_MARGIN_MINUTES', 5),
];
