<?php

use App\Enums\Status;
use App\Models\Image;
use App\Models\Webhook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

const WEBHOOK_SECRET = 'whsec_test';

beforeEach(function () {
    config(['pixelforge.webhook_secret' => WEBHOOK_SECRET]);
});

/**
 * @param  array<string, mixed>  $generation
 * @return array<string, mixed>
 */
function pixelforgeEvent(string $type, Image $image, array $generation = [], string $eventId = 'evt_1'): array
{
    return [
        'id' => $eventId,
        'object' => 'event',
        'type' => $type,
        'created_at' => '2026-11-27T12:00:00Z',
        'data' => [
            'object' => [
                'id' => 'gen_1',
                'object' => 'generation',
                'status' => 'queued',
                'metadata' => ['image_id' => (string) $image->id],
                'image_url' => null,
                'image_url_expires_at' => null,
                'usage' => null,
                'rates' => [
                    'input_text_tokens' => '5.00',
                    'input_image_tokens' => '10.00',
                    'output_tokens' => '40.00',
                    'reasoning_tokens' => '12.50',
                ],
                'error' => null,
                'started_at' => null,
                'completed_at' => null,
                ...$generation,
            ],
        ],
    ];
}

/**
 * @return array<string, mixed>
 */
function processingGeneration(): array
{
    return ['status' => 'processing', 'started_at' => '2026-11-27T12:00:05Z'];
}

/**
 * @return array<string, mixed>
 */
function succeededGeneration(): array
{
    return [
        'status' => 'succeeded',
        'image_url' => 'https://pixelforge.promptedit.dev/images/gen_1.png',
        'image_url_expires_at' => '2026-11-28T12:00:20Z',
        'usage' => [
            'input_text_tokens' => 100,
            'input_image_tokens' => 0,
            'output_tokens' => 1100,
            'reasoning_tokens' => 1000,
            'total_tokens' => 2200,
        ],
        'started_at' => '2026-11-27T12:00:05Z',
        'completed_at' => '2026-11-27T12:00:20Z',
    ];
}

/**
 * @param  array<string, mixed>  $event
 */
function sendWebhook(array $event, ?int $timestamp = null, string $secret = WEBHOOK_SECRET): TestResponse
{
    $body = json_encode($event);
    $timestamp ??= time();
    $signature = hash_hmac('sha256', "{$timestamp}.{$body}", $secret);

    return test()->call('POST', route('webhooks.pixelforge'), server: [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_PIXELFORGE_SIGNATURE' => "t={$timestamp},v1={$signature}",
    ], content: $body);
}

test('rejects a webhook signed with the wrong secret', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);

    sendWebhook(pixelforgeEvent('generation.succeeded', $image, succeededGeneration()), secret: 'whsec_wrong')
        ->assertBadRequest();

    expect($image->fresh()->status)->toBe(Status::PENDING)
        ->and(Webhook::count())->toBe(0);
});

test('rejects a webhook with a stale timestamp', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);

    sendWebhook(pixelforgeEvent('generation.succeeded', $image, succeededGeneration()), timestamp: time() - 301)
        ->assertBadRequest();

    expect($image->fresh()->status)->toBe(Status::PENDING);
});

test('rejects a webhook without a signature', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);

    $this->postJson(
        route('webhooks.pixelforge'),
        pixelforgeEvent('generation.succeeded', $image, succeededGeneration()),
    )->assertBadRequest();

    expect($image->fresh()->status)->toBe(Status::PENDING)
        ->and(Webhook::count())->toBe(0);
});

test('records the actual cost with markup when a generation succeeds', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);

    sendWebhook(pixelforgeEvent('generation.succeeded', $image, succeededGeneration()))->assertNoContent();

    $image->refresh();

    // 100 × 5000 + 1100 × 40000 + 1000 × 12500 nano-dollars
    expect($image->status)->toBe(Status::SUCCEEDED)
        ->and($image->pixelforge_id)->toBe('gen_1')
        ->and($image->price_nano)->toBe(57_000_000)
        ->and($image->user_price_nano)->toBe(71_250_000);
});

test('a failed generation costs nothing', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);

    sendWebhook(pixelforgeEvent('generation.failed', $image, [
        'status' => 'failed',
        'error' => ['code' => 'generation_failed', 'message' => 'The model could not produce an image.'],
        'completed_at' => '2026-11-27T12:00:20Z',
    ]))->assertNoContent();

    $image->refresh();

    expect($image->status)->toBe(Status::FAILED)
        ->and($image->error['code'])->toBe('generation_failed')
        ->and($image->price_nano)->toBe(0)
        ->and($image->user_price_nano)->toBe(0);
});

test('an event delivered twice is recorded once', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    $event = pixelforgeEvent('generation.succeeded', $image, succeededGeneration());

    sendWebhook($event)->assertNoContent();
    $image->update(['user_price_nano' => 1]);
    sendWebhook($event)->assertNoContent();

    expect(Webhook::count())->toBe(1)
        ->and(Webhook::first()->generation_id)->toBe('gen_1')
        ->and(Webhook::first()->payload['id'])->toBe('evt_1')
        ->and($image->fresh()->user_price_nano)->toBe(1);
});

test('a processing event arriving after success does not move the generation back', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);

    sendWebhook(pixelforgeEvent('generation.succeeded', $image, succeededGeneration(), 'evt_2'))->assertNoContent();
    sendWebhook(pixelforgeEvent('generation.processing', $image, processingGeneration(), 'evt_1'))->assertNoContent();

    $image->refresh();

    expect($image->status)->toBe(Status::SUCCEEDED)
        ->and($image->price_nano)->toBe(57_000_000);
});

test('a generation we failed locally is recovered when Pixelforge reports success', function () {
    $image = Image::factory()->create([
        'pixelforge_id' => null,
        'status' => Status::FAILED,
        'error' => ['code' => 'submit_failed', 'message' => 'Service is not available'],
        'price_nano' => 0,
        'user_price_nano' => 0,
    ]);

    sendWebhook(pixelforgeEvent('generation.succeeded', $image, succeededGeneration()))->assertNoContent();

    $image->refresh();

    expect($image->status)->toBe(Status::SUCCEEDED)
        ->and($image->error)->toBeNull()
        ->and($image->price_nano)->toBe(57_000_000);
});

test('a generation we failed locally is reopened when Pixelforge reports processing', function () {
    $image = Image::factory()->create([
        'pixelforge_id' => null,
        'status' => Status::FAILED,
        'error' => ['code' => 'submit_failed', 'message' => 'Service is not available'],
        'price_nano' => 0,
        'user_price_nano' => 0,
    ]);

    sendWebhook(pixelforgeEvent('generation.processing', $image, processingGeneration()))->assertNoContent();

    $image->refresh();

    expect($image->status)->toBe(Status::PROCESSING)
        ->and($image->error)->toBeNull()
        ->and($image->price_nano)->toBeNull()
        ->and($image->user_price_nano)->toBeNull();
});

test('a generation failed by Pixelforge is not changed by a later success', function () {
    $image = Image::factory()->create([
        'pixelforge_id' => 'gen_1',
        'status' => Status::FAILED,
        'error' => ['code' => 'generation_failed', 'message' => 'The model could not produce an image.'],
        'price_nano' => 0,
        'user_price_nano' => 0,
    ]);

    sendWebhook(pixelforgeEvent('generation.succeeded', $image, succeededGeneration()))->assertNoContent();

    $image->refresh();

    expect($image->status)->toBe(Status::FAILED)
        ->and($image->error['code'])->toBe('generation_failed')
        ->and($image->price_nano)->toBe(0)
        ->and($image->user_price_nano)->toBe(0);
});

test('an event for a missing image is acknowledged', function () {
    $image = Image::factory()->make(['id' => 999, 'user_id' => null]);

    sendWebhook(pixelforgeEvent('generation.succeeded', $image, succeededGeneration()))->assertNoContent();

    expect(Image::count())->toBe(0);
});

test('an event that cannot be applied is acknowledged without changing the image', function (array $generation) {
    $image = Image::factory()->create(['pixelforge_id' => null]);

    sendWebhook(pixelforgeEvent('generation.processing', $image, $generation))->assertNoContent();

    $image->refresh();

    expect($image->status)->toBe(Status::PENDING)
        ->and($image->pixelforge_id)->toBeNull();
})->with([
    'unknown status' => [['status' => 'paused']],
    'missing status' => [['status' => null]],
    'missing image reference' => [['status' => 'processing', 'metadata' => []]],
]);

test('a ping event is acknowledged without being stored', function () {
    sendWebhook([
        'id' => 'evt_ping',
        'object' => 'event',
        'type' => 'ping',
        'created_at' => '2026-11-27T12:00:00Z',
        'data' => ['object' => []],
    ])->assertNoContent();

    expect(Webhook::count())->toBe(0);
});

test('a webhook is refused with 500 until the secret is configured', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    config(['pixelforge.webhook_secret' => null]);

    sendWebhook(pixelforgeEvent('generation.succeeded', $image, succeededGeneration()), secret: '')
        ->assertInternalServerError();

    expect($image->fresh()->status)->toBe(Status::PENDING)
        ->and(Webhook::count())->toBe(0);
});

test('an event that fails to be saved is not recorded so that its retry is processed', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    $event = pixelforgeEvent('generation.succeeded', $image, succeededGeneration());
    $broken = $event;
    $broken['data']['object']['rates'] = [];

    sendWebhook($broken)->assertInternalServerError();

    expect(Webhook::count())->toBe(0)
        ->and($image->fresh()->status)->toBe(Status::PENDING);

    sendWebhook($event)->assertNoContent();

    expect($image->fresh()->status)->toBe(Status::SUCCEEDED);
});

test('an event with an invalid image id is acknowledged without changing any image', function (mixed $imageId) {
    $image = Image::factory()->create(['id' => 12, 'pixelforge_id' => null]);

    sendWebhook(pixelforgeEvent('generation.processing', $image, [
        ...processingGeneration(),
        'metadata' => ['image_id' => $imageId],
    ]))->assertNoContent();

    expect($image->fresh()->status)->toBe(Status::PENDING)
        ->and(Webhook::count())->toBe(1);
})->with([
    'letters' => ['abc'],
    'number with letters' => ['12abc'],
    'fraction' => ['12.5'],
    'zero' => ['0'],
    'negative' => ['-12'],
    'too big' => ['99999999999999999999'],
    'array' => [['12']],
    'empty' => [''],
]);

test('an event of a generation that belongs to another image is acknowledged without changing it', function () {
    $image = Image::factory()->create(['pixelforge_id' => 'gen_mine', 'status' => Status::PROCESSING]);

    sendWebhook(pixelforgeEvent('generation.succeeded', $image, [...succeededGeneration(), 'id' => 'gen_foreign']))
        ->assertNoContent();

    expect($image->fresh())
        ->pixelforge_id->toBe('gen_mine')
        ->status->toBe(Status::PROCESSING);
});
