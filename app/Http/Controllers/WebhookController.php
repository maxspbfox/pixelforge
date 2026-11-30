<?php

namespace App\Http\Controllers;

use App\Services\WebhookService;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function store(Request $request, WebhookService $webhookService)
    {
        if (! $webhookService->isSecretConfigured()) {
            abort(500, 'Webhook secret not configured');
        }

        $payload = $request->getContent();

        if (! $webhookService->hasValidSignature($payload, $request->header('Pixelforge-Signature'))) {
            abort(400, 'Signature verification failed');
        }

        $event = json_decode($payload, true);

        if (! $webhookService->hasProcessableEvent($event)) {
            logger($event);

            return response()->noContent();
        }

        $webhookService->handle($event);

        return response()->noContent();
    }
}
