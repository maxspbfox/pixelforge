<?php

namespace App\Services;

use App\Enums\Status;

class ImageAttributesMapper
{
    public static function attributes(array $generation): array
    {
        return match ($generation['status'] ?? null) {
            Status::QUEUED->value => self::queueAttributes($generation),
            Status::PROCESSING->value => self::processingAttributes($generation),
            Status::SUCCEEDED->value => self::succeededAttributes($generation),
            Status::FAILED->value => self::failedAttributes($generation),
            default => [],
        };
    }

    protected static function queueAttributes(array $generation): array
    {
        return [
            'pixelforge_id' => $generation['id'],
            'status' => $generation['status'],
            'rates' => $generation['rates'] ?? null,
            'error' => null,
            'price_nano' => null,
            'user_price_nano' => null,
        ];
    }

    protected static function succeededAttributes(array $generation): array
    {
        $actualPrices = PriceService::actualPriceNano($generation['usage'], $generation['rates']);

        return [
            'pixelforge_id' => $generation['id'],
            'status' => $generation['status'],
            'image_url' => $generation['image_url'],
            'image_url_expires_at' => $generation['image_url_expires_at'],
            'usage' => $generation['usage'],
            'rates' => $generation['rates'],
            'error' => null,
            'price_nano' => $actualPrices['price_nano'],
            'user_price_nano' => $actualPrices['user_price_nano'],
            'started_at' => $generation['started_at'],
            'completed_at' => $generation['completed_at'],
        ];
    }

    protected static function processingAttributes(array $generation): array
    {
        return [
            'pixelforge_id' => $generation['id'],
            'status' => $generation['status'],
            'error' => null,
            'price_nano' => null,
            'user_price_nano' => null,
            'started_at' => $generation['started_at'] ?? null,
        ];
    }

    protected static function failedAttributes(array $generation): array
    {
        return [
            'pixelforge_id' => $generation['id'],
            'status' => $generation['status'],
            'error' => $generation['error'],
            'started_at' => $generation['started_at'] ?? null,
            'completed_at' => $generation['completed_at'] ?? null,
            'price_nano' => 0,
            'user_price_nano' => 0,
        ];
    }
}
