<?php

use App\Enums\Status;
use App\Jobs\GenerateImage;
use App\Models\Image;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'pixelforge.api_key' => 'pf_test',
        'pixelforge.url' => 'https://pixelforge.test/v1',
    ]);

    Http::preventStrayRequests();
});

/**
 * @param  array<string, mixed>  $generation
 * @return array<string, mixed>
 */
function submitResponse(array $generation = []): array
{
    return [
        'id' => 'gen_1',
        'object' => 'generation',
        'status' => 'queued',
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
    ];
}

/**
 * @return array<string, mixed>
 */
function replayedSuccess(): array
{
    return submitResponse([
        'status' => 'succeeded',
        'image_url' => 'https://pixelforge.test/images/gen_1.png',
        'image_url_expires_at' => '2026-11-28T12:00:20Z',
        'usage' => ['input_text_tokens' => 100, 'output_tokens' => 1000],
        'started_at' => '2026-11-27T12:00:05Z',
        'completed_at' => '2026-11-27T12:00:20Z',
    ]);
}

function submitImage(Image $image): GenerateImage
{
    $job = (new GenerateImage($image->id))->withFakeQueueInteractions();

    app()->call([$job, 'handle']);

    return $job;
}

test('an accepted generation is queued under its Pixelforge id', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::response(submitResponse(), 201)]);

    submitImage($image);

    expect($image->refresh()->status)->toBe(Status::QUEUED)
        ->and($image->pixelforge_id)->toBe('gen_1');

    Http::assertSent(fn ($request) => $request->hasHeader('Idempotency-Key', $image->uuid));
});

test('every accepted generation keeps its own Pixelforge id', function () {
    [$first, $second] = Image::factory()->count(2)->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::sequence()
        ->push(submitResponse(), 201)
        ->push(submitResponse(['id' => 'gen_2']), 201)]);

    submitImage($first);
    submitImage($second);

    expect($first->fresh()->pixelforge_id)->toBe('gen_1')
        ->and($second->fresh()->pixelforge_id)->toBe('gen_2');
});

test('a success delivered before the submit response is not moved back', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => function () use ($image) {
        Image::whereKey($image->id)->update([
            'status' => Status::SUCCEEDED->value,
            'pixelforge_id' => 'gen_1',
            'price_nano' => 57_000_000,
        ]);

        return Http::response(submitResponse(), 201);
    }]);

    submitImage($image);

    expect($image->refresh()->status)->toBe(Status::SUCCEEDED)
        ->and($image->pixelforge_id)->toBe('gen_1')
        ->and($image->price_nano)->toBe(57_000_000);
});

test('an already submitted generation is not sent again', function () {
    $image = Image::factory()->create(['pixelforge_id' => 'gen_1', 'status' => Status::QUEUED]);
    Http::fake();

    submitImage($image);

    Http::assertNothingSent();
});

test('a temporary refusal is retried after the requested delay', function (int $status, string $code) {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::response(
        ['error' => ['code' => $code, 'message' => 'Try again later.']],
        $status,
        ['Retry-After' => '7'],
    )]);

    submitImage($image)->assertReleased(7);

    expect($image->fresh()->status)->toBe(Status::PENDING);
})->with([
    'rate limit' => [429, 'rate_limit_exceeded'],
    'concurrency limit' => [429, 'concurrency_limit_exceeded'],
    'overloaded' => [503, 'overloaded'],
]);

test('a connection failure is retried', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::failedConnection()]);

    submitImage($image)->assertReleased();

    expect($image->fresh()->status)->toBe(Status::PENDING);
});

test('a content policy violation fails without a retry or a charge', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::response(
        ['error' => ['code' => 'content_policy_violation', 'message' => 'Prompt rejected.']],
        400,
    )]);

    submitImage($image)->assertNotReleased();

    expect($image->refresh()->status)->toBe(Status::FAILED)
        ->and($image->error['code'])->toBe('content_policy_violation')
        ->and($image->price_nano)->toBe(0)
        ->and($image->user_price_nano)->toBe(0);
});

test('a server failure without a known error code is retried because the generation may exist', function (int $status, string $body) {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::response($body, $status)]);

    submitImage($image)->assertReleased();

    expect($image->refresh()->status)->toBe(Status::PENDING)
        ->and($image->pixelforge_id)->toBeNull();
})->with([
    'empty 500' => [500, ''],
    '500 with an unknown code' => [500, '{"error":{"code":"internal_error","message":"Oops."}}'],
    'html 502' => [502, '<html>Bad Gateway</html>'],
    'empty 503' => [503, ''],
    'html 504' => [504, '<html>Gateway Timeout</html>'],
]);

test('a success response without a generation id is retried', function (string $body) {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::response($body)]);

    submitImage($image)->assertReleased();

    expect($image->refresh()->status)->toBe(Status::PENDING)
        ->and($image->pixelforge_id)->toBeNull();
})->with([
    'empty body' => [''],
    'html body' => ['<html>OK</html>'],
    'json without id' => ['{"status":"queued"}'],
]);

test('a rate limit without an error code is retried after the requested delay', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::response('', 429, ['Retry-After' => '7'])]);

    submitImage($image)->assertReleased(7);

    expect($image->fresh()->status)->toBe(Status::PENDING);
});

test('a permanent refusal fails without a retry', function (int $status, string $code) {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::response(
        ['error' => ['code' => $code, 'message' => 'Refused.']],
        $status,
    )]);

    submitImage($image)->assertNotReleased();

    expect($image->refresh()->status)->toBe(Status::FAILED)
        ->and($image->error['code'])->toBe($code);
})->with([
    'invalid api key' => [401, 'invalid_api_key'],
    'validation failed' => [422, 'validation_failed'],
    'idempotency key reused' => [409, 'idempotency_key_reused'],
    'not found' => [404, 'not_found'],
    'daily limit' => [429, 'daily_limit_exceeded'],
    'unknown code' => [400, 'something_new'],
]);

test('a client error without an error code fails without a retry', function (string $body) {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::response($body, 400)]);

    submitImage($image)->assertNotReleased();

    expect($image->refresh()->status)->toBe(Status::FAILED)
        ->and($image->isSubmitFailed())->toBeFalse();
})->with([
    'html body' => ['<html>Bad Request</html>'],
    'error without code' => ['{"error":{"message":"Bad request."}}'],
]);

test('running out of retries marks the generation as a submit failure', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);

    (new GenerateImage($image->id))->failed(null);

    expect($image->refresh()->status)->toBe(Status::FAILED)
        ->and($image->isSubmitFailed())->toBeTrue();
});

test('the rates of an accepted generation are stored', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::response(submitResponse(), 201)]);

    submitImage($image);

    expect($image->refresh()->rates)->toEqual(submitResponse()['rates']);
});

test('a replayed success stores the image and the price', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::response(replayedSuccess())]);

    submitImage($image);

    expect($image->refresh()->status)->toBe(Status::SUCCEEDED)
        ->and($image->pixelforge_id)->toBe('gen_1')
        ->and($image->image_url)->toBe('https://pixelforge.test/images/gen_1.png')
        ->and($image->usage)->toEqual(['input_text_tokens' => 100, 'output_tokens' => 1000])
        ->and($image->price_nano)->toBe(40_500_000)
        ->and($image->user_price_nano)->toBe(50_625_000);
});

test('replayed dates are stored in the database date format', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::response(replayedSuccess())]);

    submitImage($image);

    $this->assertDatabaseHas('images', [
        'id' => $image->id,
        'image_url_expires_at' => '2026-11-28 12:00:20',
        'started_at' => '2026-11-27 12:00:05',
        'completed_at' => '2026-11-27 12:00:20',
    ]);
});

test('a replayed failure stores the error without a charge', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::response(submitResponse([
        'status' => 'failed',
        'error' => ['code' => 'internal_error', 'message' => 'You were not charged.'],
        'started_at' => '2026-11-27T12:00:05Z',
        'completed_at' => '2026-11-27T12:00:20Z',
    ]))]);

    submitImage($image);

    expect($image->refresh()->status)->toBe(Status::FAILED)
        ->and($image->error['code'])->toBe('internal_error')
        ->and($image->price_nano)->toBe(0)
        ->and($image->user_price_nano)->toBe(0);
});

test('a replayed success is applied when a processing webhook arrived during the request', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => function () use ($image) {
        Image::whereKey($image->id)->update([
            'status' => Status::PROCESSING->value,
            'pixelforge_id' => 'gen_1',
        ]);

        return Http::response(replayedSuccess());
    }]);

    submitImage($image);

    expect($image->refresh()->status)->toBe(Status::SUCCEEDED)
        ->and($image->price_nano)->toBe(40_500_000);
});

test('an accepted generation without optional fields is still stored', function (array $response, Status $status) {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::response($response, 201)]);

    submitImage($image);

    expect($image->refresh()->status)->toBe($status)
        ->and($image->pixelforge_id)->toBe('gen_1');
})->with([
    'queued without rates' => [['id' => 'gen_1', 'status' => 'queued'], Status::QUEUED],
    'processing without a start date' => [['id' => 'gen_1', 'status' => 'processing'], Status::PROCESSING],
    'failed without dates' => [
        ['id' => 'gen_1', 'status' => 'failed', 'error' => ['code' => 'internal_error', 'message' => 'Oops.']],
        Status::FAILED,
    ],
]);

test('the Pixelforge id is kept when the status cannot be applied', function (array $response) {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::response($response, 201)]);

    submitImage($image);

    expect($image->refresh()->status)->toBe(Status::PENDING)
        ->and($image->pixelforge_id)->toBe('gen_1');
})->with([
    'unknown status' => [['id' => 'gen_1', 'status' => 'canceled']],
    'missing status' => [['id' => 'gen_1']],
]);

test('a generation is sent from the queue instead of the request', function () {
    Http::fake();
    Queue::fake();
    $image = Image::factory()->create(['pixelforge_id' => null]);

    GenerateImage::dispatch($image->id);

    Queue::assertPushed(GenerateImage::class, 1);
    Http::assertNothingSent();
});

test('a generation waiting in the queue is not queued twice', function () {
    Http::fake();
    Queue::fake();
    $images = Image::factory()->count(2)->create(['pixelforge_id' => null]);

    GenerateImage::dispatch($images[0]->id);
    GenerateImage::dispatch($images[0]->id);
    GenerateImage::dispatch($images[1]->id);

    Queue::assertPushed(GenerateImage::class, 2);
});

test('a lost job can be queued again after its retries are over', function () {
    config(['pixelforge.submit_retry_minutes' => 30, 'pixelforge.lost_margin_minutes' => 5]);
    Http::fake();
    Queue::fake();
    $image = Image::factory()->create(['pixelforge_id' => null]);

    GenerateImage::dispatch($image->id);
    $this->travel(30)->minutes();
    GenerateImage::dispatch($image->id);
    Queue::assertPushed(GenerateImage::class, 1);

    $this->travel(5)->minutes();
    $this->travel(1)->seconds();
    GenerateImage::dispatch($image->id);
    Queue::assertPushed(GenerateImage::class, 2);
});

test('a job is retried for the configured time', function () {
    config(['pixelforge.submit_retry_minutes' => 45]);
    $this->freezeSecond();

    expect((new GenerateImage(1))->retryUntil()->getTimestamp())->toBe(now()->addMinutes(45)->getTimestamp());
});

test('the delay grows with every attempt up to a minute', function (int $attempts, ?int $retryAfter, int $expectedDelay) {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::response(
        ['error' => ['code' => 'concurrency_limit_exceeded', 'message' => 'Too many generations.']],
        429,
        $retryAfter === null ? [] : ['Retry-After' => (string) $retryAfter],
    )]);
    $job = (new GenerateImage($image->id))->withFakeQueueInteractions();
    $job->job->attempts = $attempts;

    app()->call([$job, 'handle']);

    $job->assertReleased($expectedDelay);
})->with([
    'first attempt' => [1, 5, 5],
    'later attempt' => [4, 5, 20],
    'longer requested delay' => [2, 40, 40],
    'no requested delay' => [3, null, 15],
    'many attempts' => [100, 5, 60],
    'too long requested delay' => [1, 600, 60],
]);

function refusedSubmit(int $status, ?string $code): void
{
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake(['pixelforge.test/v1/generations' => Http::response(
        $code === null ? '' : ['error' => ['code' => $code, 'message' => 'Try again later.']],
        $status,
    )]);
}

test('an outage is given up on the sixth time without a charge', function (int $status, ?string $code) {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    refusedSubmit($status, $code);

    foreach (range(1, 5) as $outage) {
        submitImage($image)->assertReleased();
    }
    expect($image->fresh()->status)->toBe(Status::PENDING);

    submitImage($image)->assertNotReleased();

    expect($image->fresh())
        ->status->toBe(Status::FAILED)
        ->user_price_nano->toBe(0)
        ->error->toBe([
            'message' => 'Pixelforge is temporarily unavailable. You were not charged, please try again.',
            'code' => 'submit_failed',
        ]);
})->with([
    'overloaded' => [503, 'overloaded'],
    'server error without a code' => [502, null],
]);

test('connection failures are given up on the sixth time', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    Http::fake(['pixelforge.test/v1/generations' => Http::failedConnection()]);

    foreach (range(1, 6) as $outage) {
        submitImage($image);
    }

    expect($image->fresh()->status)->toBe(Status::FAILED);
});

test('waiting for a free slot is never given up before the retry window is over', function (string $code) {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    refusedSubmit(429, $code);

    foreach (range(1, 20) as $attempt) {
        submitImage($image)->assertReleased();
    }

    expect($image->fresh()->status)->toBe(Status::PENDING);
})->with(['concurrency_limit_exceeded', 'rate_limit_exceeded']);

test('a single outage does not fail an image that waited for a free slot', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    refusedSubmit(429, 'concurrency_limit_exceeded');
    foreach (range(1, 20) as $attempt) {
        submitImage($image);
    }
    refusedSubmit(503, 'overloaded');

    submitImage($image)->assertReleased();

    expect($image->fresh()->status)->toBe(Status::PENDING);
});

test('outages of one image do not affect another', function () {
    $images = Image::factory()->count(2)->create(['pixelforge_id' => null]);
    refusedSubmit(503, 'overloaded');
    foreach (range(1, 6) as $outage) {
        submitImage($images[0]);
    }

    submitImage($images[1])->assertReleased();

    expect($images[1]->fresh()->status)->toBe(Status::PENDING);
});
