<?php

namespace App\Services;

use App\Enums\Status;
use App\Enums\WebhookType;
use App\Models\Image;
use App\Models\Webhook;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class WebhookService
{
    public function handle(array $event): void
    {
        DB::transaction(function () use ($event) {
            $inserted = Webhook::insertOrIgnore([
                'event_id' => $event['id'],
                'type' => $event['type'],
                'created_at' => Carbon::parse($event['created_at']),
            ]);

            if ($inserted === 0) {
                return;
            }

            $eventData = $event['data']['object'] ?? null;
            $imageId = $eventData['metadata']['image_id'] ?? null;

            if (! $eventData || ! $imageId) {
                return;
            }

            $image = Image::query()
                ->where('id', $imageId)
                ->whereNotIn('status', Status::values(Status::finalStatuses()))
                ->lockForUpdate()
                ->first();

            if (! $image) {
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

    public function hasProcessableEvent(array $event): bool
    {
        return in_array($event['type'], WebhookType::values(WebhookType::processableEvents()), true);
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
}
