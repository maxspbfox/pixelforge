<?php

namespace App\Http\Controllers;

use App\Services\WebhookService;

class WebhookController extends Controller
{
    public function store(WebhookService $service)
    {
        if (! config('pixelforge.webhook_secret')) {
            abort(500, 'Webhook secret not configured');
        }

        logger(request()->all());

        return $service->handle();
    }
}
