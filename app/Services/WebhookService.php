<?php

namespace App\Services;

use App\Enums\WebhookType;
use App\Models\Webhook;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WebhookService
{
    public function __construct(protected ImageService $imageService) {}

    public function handle(array $event): void
    {
        DB::transaction(function () use ($event) {
            $eventData = $event['data']['object'] ?? null;
            $imageId = $this->imageId($eventData['metadata']['image_id'] ?? null);
            $generationId = $eventData['id'] ?? null;

            $inserted = Webhook::insertOrIgnore([
                'event_id' => $event['id'],
                'generation_id' => $generationId,
                'payload' => json_encode($event),
                'type' => $event['type'],
                'created_at' => Carbon::parse($event['created_at']),
            ]);

            if ($inserted === 0) {
                return;
            }

            $context = [
                'event_id' => $event['id'],
                'generation_id' => $generationId,
                'image_id' => $imageId,
                'status' => $eventData['status'] ?? null,
            ];

            if (! $eventData || ! $imageId) {
                Log::warning('Webhook event has no image reference', $context);

                return;
            }

            $this->imageService->save($imageId, $eventData);
        });
    }

    protected function imageId(mixed $imageId): ?int
    {
        return filter_var($imageId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    }

    public function hasValidSignature($payload, $header): bool
    {
        $signature = [];

        foreach (explode(',', (string) $header) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            $signature[$key] = $value;
        }

        $timestamp = (int) ($signature['t'] ?? 0);

        $expected = hash_hmac('sha256', "{$timestamp}.{$payload}", config('pixelforge.webhook_secret'));

        if (! hash_equals($expected, $signature['v1'] ?? '') || abs(time() - $timestamp) > 300) {
            return false;
        }

        return true;
    }

    public function isSecretConfigured(): bool
    {
        return filled(config('pixelforge.webhook_secret'));
    }

    public function hasProcessableEvent(mixed $event): bool
    {
        return is_array($event) && in_array($event['type'] ?? null, WebhookType::values(WebhookType::processableEvents()), true);
    }
}
