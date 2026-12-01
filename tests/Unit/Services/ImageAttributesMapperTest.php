<?php

use App\Services\ImageAttributesMapper;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config(['pixelforge.markup_percentage' => 25]);
});

test('a queued generation keeps its rates and has no price yet', function () {
    expect(ImageAttributesMapper::attributes([
        'id' => 'gen_1',
        'status' => 'queued',
        'rates' => ['output_tokens' => '40.00'],
    ]))->toBe([
        'pixelforge_id' => 'gen_1',
        'status' => 'queued',
        'rates' => ['output_tokens' => '40.00'],
        'error' => null,
        'price_nano' => null,
        'user_price_nano' => null,
    ]);
});

test('a processing generation has a start date and no price yet', function () {
    expect(ImageAttributesMapper::attributes([
        'id' => 'gen_1',
        'status' => 'processing',
        'started_at' => '2026-11-27T12:00:05Z',
    ]))->toBe([
        'pixelforge_id' => 'gen_1',
        'status' => 'processing',
        'error' => null,
        'price_nano' => null,
        'user_price_nano' => null,
        'started_at' => '2026-11-27T12:00:05Z',
    ]);
});

test('a succeeded generation has the image, the cost and the marked up price', function () {
    expect(ImageAttributesMapper::attributes([
        'id' => 'gen_1',
        'status' => 'succeeded',
        'image_url' => 'https://pixelforge.test/gen_1.png',
        'image_url_expires_at' => '2026-11-28T12:00:20Z',
        'usage' => ['output_tokens' => 1000],
        'rates' => ['output_tokens' => '40.00'],
        'started_at' => '2026-11-27T12:00:05Z',
        'completed_at' => '2026-11-27T12:00:20Z',
    ]))->toBe([
        'pixelforge_id' => 'gen_1',
        'status' => 'succeeded',
        'image_url' => 'https://pixelforge.test/gen_1.png',
        'image_url_expires_at' => '2026-11-28T12:00:20Z',
        'usage' => ['output_tokens' => 1000],
        'rates' => ['output_tokens' => '40.00'],
        'error' => null,
        'price_nano' => 40_000_000,
        'user_price_nano' => 50_000_000,
        'started_at' => '2026-11-27T12:00:05Z',
        'completed_at' => '2026-11-27T12:00:20Z',
    ]);
});

test('a failed generation keeps the error and is free', function () {
    $error = ['code' => 'internal_error', 'message' => 'You were not charged.'];

    expect(ImageAttributesMapper::attributes(['id' => 'gen_1', 'status' => 'failed', 'error' => $error]))->toBe([
        'pixelforge_id' => 'gen_1',
        'status' => 'failed',
        'error' => $error,
        'started_at' => null,
        'completed_at' => null,
        'price_nano' => 0,
        'user_price_nano' => 0,
    ]);
});

test('a generation without a known status changes nothing', function (array $generation) {
    expect(ImageAttributesMapper::attributes(['id' => 'gen_1', ...$generation]))->toBe([]);
})->with([
    'unknown status' => [['status' => 'paused']],
    'our own status' => [['status' => 'pending']],
    'null status' => [['status' => null]],
    'no status' => [[]],
]);
