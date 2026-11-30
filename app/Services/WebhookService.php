<?php

namespace App\Services;

use App\Enums\Status;
use App\Enums\WebhookType;
use App\Models\Image;
use App\Models\Webhook;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WebhookService
{
    public function handle(array $event): void
    {
        DB::transaction(function () use ($event) {
            $eventData = $event['data']['object'] ?? null;
            $imageId = $eventData['metadata']['image_id'] ?? null;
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

            $image = Image::query()
                ->where('id', $imageId)
                ->lockForUpdate()
                ->first();

            if (! $image) {
                Log::warning('Image not found', $context);

                return;
            }

            $nextStatus = Status::tryFrom($eventData['status'] ?? '');

            if (! $nextStatus) {
                Log::warning('Unknown status', $context);

                return;
            }

            if (! $image->canTransitionTo($nextStatus)) {
                Log::debug('Cannot transition image to next status', $context);

                return;
            }

            $attributes = $this->eventAttributes($eventData);

            $image->update($attributes);
        });
    }

    /**
     * @TODO add factory
     */
    protected function eventAttributes(array $eventData): array
    {
        return match ($eventData['status'] ?? null) {
            Status::PROCESSING->value => $this->processingEventAttributes($eventData),
            Status::SUCCEEDED->value => $this->succeededEventAttributes($eventData),
            Status::FAILED->value => $this->failedEventAttributes($eventData),
            default => [],
        };
    }

    protected function succeededEventAttributes(array $attributes): array
    {
        $actualPrices = PriceService::actualPriceNano($attributes['usage'], $attributes['rates']);

        return [
            'pixelforge_id' => $attributes['id'],
            'status' => $attributes['status'],
            'image_url' => $attributes['image_url'],
            'image_url_expires_at' => $attributes['image_url_expires_at'],
            'usage' => $attributes['usage'],
            'rates' => $attributes['rates'],
            'error' => null,
            'price_nano' => $actualPrices['price_nano'],
            'user_price_nano' => $actualPrices['user_price_nano'],
            'started_at' => $attributes['started_at'],
            'completed_at' => $attributes['completed_at'],
        ];
    }

    protected function processingEventAttributes(array $attributes): array
    {
        return [
            'pixelforge_id' => $attributes['id'],
            'status' => $attributes['status'],
            'error' => null,
            'price_nano' => null,
            'user_price_nano' => null,
            'started_at' => $attributes['started_at'],
        ];
    }

    protected function failedEventAttributes(array $attributes): array
    {
        return [
            'pixelforge_id' => $attributes['id'],
            'status' => $attributes['status'],
            'error' => $attributes['error'],
            'started_at' => $attributes['started_at'],
            'completed_at' => $attributes['completed_at'],
            'price_nano' => 0,
            'user_price_nano' => 0,
        ];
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
