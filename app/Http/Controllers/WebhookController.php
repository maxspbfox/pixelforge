<?php

namespace App\Http\Controllers;

use App\Services\WebhookService;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function store(Request $request, WebhookService $service)
    {
        if (! config('pixelforge.webhook_secret')) {
            abort(500, 'Webhook secret not configured');
        }

        $payload = $request->getContent();

        if (! $service->hasValidSignature($payload, $request->header('Pixelforge-Signature'))) {
            abort(400, 'Signature verification failed');
        }

        $event = json_decode($payload, true);

        if (! is_array($event) || ! $service->hasProcessableEvent($event)) {
            logger($event);

            return response()->noContent();
        }

        $service->handle($event);

        return response()->noContent();
    }
}
