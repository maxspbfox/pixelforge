<?php

use App\Enums\Status;
use App\Jobs\GenerateImage;
use App\Models\Image;
use App\Services\PollingService;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'pixelforge.api_key' => 'pf_test',
        'pixelforge.url' => 'https://pixelforge.test/v1',
        'pixelforge.markup_percentage' => 25,
    ]);

    Http::preventStrayRequests();
    $this->freezeSecond();
});

function stuckImage(string $pixelforgeId, int $minutes = 5, Status $status = Status::PROCESSING): Image
{
    return Image::factory()->create([
        'pixelforge_id' => $pixelforgeId,
        'status' => $status,
        'updated_at' => now()->subMinutes($minutes),
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function polledSuccess(string $pixelforgeId, array $overrides = []): array
{
    return [
        'id' => $pixelforgeId,
        'object' => 'generation',
        'status' => 'succeeded',
        'image_url' => "https://pixelforge.test/images/{$pixelforgeId}.png",
        'image_url_expires_at' => '2026-11-28T12:00:20Z',
        'usage' => ['output_tokens' => 1000],
        'rates' => ['output_tokens' => '40.00'],
        'error' => null,
        'started_at' => '2026-11-27T12:00:05Z',
        'completed_at' => '2026-11-27T12:00:20Z',
        ...$overrides,
    ];
}

function generationUrl(string $pixelforgeId): string
{
    return "pixelforge.test/v1/generations/{$pixelforgeId}";
}

test('a success whose webhook was lost is stored with its price', function (Status $status) {
    $image = stuckImage('gen_1', status: $status);
    Http::fake([generationUrl('gen_1') => Http::response(polledSuccess('gen_1'))]);

    app(PollingService::class)->poll();

    expect($image->fresh())
        ->status->toBe(Status::SUCCEEDED)
        ->image_url->toBe('https://pixelforge.test/images/gen_1.png')
        ->price_nano->toBe(40_000_000)
        ->user_price_nano->toBe(50_000_000);
})->with([
    'pending' => [Status::PENDING],
    'queued' => [Status::QUEUED],
    'processing' => [Status::PROCESSING],
]);

test('a failure whose webhook was lost is stored without a charge', function () {
    $image = stuckImage('gen_1');
    Http::fake([generationUrl('gen_1') => Http::response([
        'id' => 'gen_1',
        'status' => 'failed',
        'error' => ['code' => 'internal_error', 'message' => 'Failed'],
    ])]);

    app(PollingService::class)->poll();

    expect($image->fresh())
        ->status->toBe(Status::FAILED)
        ->user_price_nano->toBe(0);
});

test('an unchanged generation is not checked again for two minutes', function () {
    $image = stuckImage('gen_1');
    Http::fake([generationUrl('gen_1') => Http::response(['id' => 'gen_1', 'status' => 'processing'])]);

    app(PollingService::class)->poll();
    app(PollingService::class)->poll();

    expect($image->fresh()->status)->toBe(Status::PROCESSING);
    Http::assertSentCount(1);
});

test('only the generations unchecked for the longest time are checked', function () {
    stuckImage('gen_recent', 3);
    stuckImage('gen_oldest', 30);
    Http::fake(['pixelforge.test/*' => Http::response(['id' => 'gen_oldest', 'status' => 'processing'])]);

    app(PollingService::class)->poll(1);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/gen_oldest'));
});

test('a generation unknown to Pixelforge does not stop the others', function () {
    $unknown = stuckImage('gen_1', 30);
    $next = stuckImage('gen_2', 10);
    Http::fake([
        generationUrl('gen_1') => Http::response(['error' => ['code' => 'not_found', 'message' => 'Not found']], 404),
        generationUrl('gen_2') => Http::response(polledSuccess('gen_2')),
    ]);

    app(PollingService::class)->poll();

    expect($unknown->fresh()->status)->toBe(Status::PROCESSING)
        ->and($next->fresh()->status)->toBe(Status::SUCCEEDED);
});

test('a generation that cannot be saved is reported and does not stop the others', function (array $overrides) {
    Exceptions::fake();
    $broken = stuckImage('gen_1', 30);
    $next = stuckImage('gen_2', 10);
    Http::fake([
        generationUrl('gen_1') => Http::response(polledSuccess('gen_1', $overrides)),
        generationUrl('gen_2') => Http::response(polledSuccess('gen_2')),
    ]);

    app(PollingService::class)->poll();

    expect($broken->fresh()->status)->toBe(Status::PROCESSING)
        ->and($next->fresh()->status)->toBe(Status::SUCCEEDED);
    Exceptions::assertReportedCount(1);
})->with([
    'missing rate' => [['rates' => []]],
    'usage of a wrong type' => [['usage' => null]],
]);

test('polling stops when the next request would fail too', function (int $status, string $code) {
    $first = stuckImage('gen_1', 30);
    $next = stuckImage('gen_2', 10);
    Http::fake([
        generationUrl('gen_1') => Http::response(['error' => ['code' => $code, 'message' => 'Refused']], $status),
        generationUrl('gen_2') => Http::response(polledSuccess('gen_2')),
    ]);

    app(PollingService::class)->poll();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/gen_1'));
    expect($first->fresh()->status)->toBe(Status::PROCESSING)
        ->and($next->fresh()->status)->toBe(Status::PROCESSING);
})->with([
    'rate limit' => [429, 'rate_limit_exceeded'],
    'overloaded' => [503, 'overloaded'],
    'invalid API key' => [401, 'invalid_api_key'],
]);

test('polling stops when Pixelforge cannot be reached', function () {
    stuckImage('gen_1', 30);
    stuckImage('gen_2', 10);
    Http::fake(['pixelforge.test/*' => Http::failedConnection()]);

    app(PollingService::class)->poll();

    expect(Image::where('status', Status::PROCESSING)->count())->toBe(2)
        ->and(Image::stuck()->pluck('pixelforge_id')->all())->toBe(['gen_2']);
});

test('the command polls the stuck generations', function () {
    $image = stuckImage('gen_1');
    Http::fake([generationUrl('gen_1') => Http::response(polledSuccess('gen_1'))]);

    $this->artisan('pixelforge:poll-generations')->assertSuccessful();

    expect($image->fresh()->status)->toBe(Status::SUCCEEDED);
});

test('polling runs every minute and recovers from a killed run within five minutes', function () {
    $this->artisan('schedule:list')->assertSuccessful();

    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event) => str_contains((string) $event->command, 'pixelforge:poll-generations'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('* * * * *')
        ->and($event->withoutOverlapping)->toBeTrue()
        ->and($event->expiresAt)->toBe(5);
});

function lostImage(int $minutes = 40): Image
{
    return Image::factory()->create(['pixelforge_id' => null, 'updated_at' => now()->subMinutes($minutes)]);
}

test('a lost generation is queued again only once per lost period', function () {
    Queue::fake();
    lostImage();

    $this->artisan('pixelforge:poll-generations')->assertSuccessful();
    $this->artisan('pixelforge:poll-generations')->assertSuccessful();
    Queue::assertPushed(GenerateImage::class, 1);

    $this->travel(Image::lostAfterMinutes() * 60 + 1)->seconds();
    $this->artisan('pixelforge:poll-generations')->assertSuccessful();
    Queue::assertPushed(GenerateImage::class, 2);
});

test('the lost generations waiting for the longest time are queued first', function () {
    Queue::fake();
    lostImage(40);
    $oldest = lostImage(60);

    app(PollingService::class)->resubmitLost(1);

    Queue::assertPushed(GenerateImage::class, 1);
    Queue::assertPushed(GenerateImage::class, fn (GenerateImage $job) => $job->uniqueId() === $oldest->id);
});

test('lost generations are queued again when Pixelforge cannot be reached', function () {
    Queue::fake();
    Http::fake(['pixelforge.test/*' => Http::failedConnection()]);
    lostImage();
    stuckImage('gen_1');

    $this->artisan('pixelforge:poll-generations')->assertSuccessful();

    Queue::assertPushed(GenerateImage::class, 1);
});
