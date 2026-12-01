<?php

use App\Enums\Quality;
use App\Enums\Size;
use App\Enums\Status;
use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    $this->withoutVite();
    $this->user = User::factory()->create();
});

test('a guest is sent to the sign in page', function () {
    $this->get(route('images.index'))->assertRedirect(route('login'));
});

test('a user sees only their own images with the newest first', function () {
    $older = Image::factory()->for($this->user)->create(['created_at' => now()->subDay()]);
    $newer = Image::factory()->for($this->user)->create();
    Image::factory()->create();

    $this->actingAs($this->user)->get(route('images.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Images/Index')
            ->has('images.data', 2)
            ->where('images.data.0.id', $newer->id)
            ->where('images.data.1.id', $older->id)
            ->where('images.meta.total', 2)
            ->has('images.meta.links'));
});

test('internal details are not exposed', function () {
    Image::factory()->for($this->user)->create([
        'price_nano' => 40_000_000,
        'usage' => ['output_tokens' => 1000],
        'rates' => ['output_tokens' => '40.00'],
    ]);

    $this->actingAs($this->user)->get(route('images.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('images.data.0.price_nano')
            ->missing('images.data.0.price')
            ->missing('images.data.0.usage')
            ->missing('images.data.0.rates')
            ->missing('images.data.0.uuid')
            ->missing('images.data.0.pixelforge_id'));
});

test('prices are shown exactly without scientific notation', function (int $nano, float $dollars) {
    Image::factory()->for($this->user)->create([
        'status' => Status::SUCCEEDED,
        'estimated_min_price_nano' => $nano,
        'estimated_max_price_nano' => $nano,
        'user_price_nano' => $nano,
    ]);
    $isExactPrice = fn (?string $price) => $price !== null
        && preg_match('/^\$\d+\.\d+$/', $price) === 1
        && abs((float) substr($price, 1) - $dollars) < 0.0000000001;

    $this->actingAs($this->user)->get(route('images.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('images.data.0.estimated_min_price', $isExactPrice)
            ->where('images.data.0.estimated_max_price', $isExactPrice)
            ->where('images.data.0.user_price', $isExactPrice));
})->with([
    'usual price' => [467_343_750, 0.46734375],
    'tiny price' => [50_000, 0.00005],
    'one nano' => [1, 0.000000001],
]);

test('an image without prices has no prices instead of zero', function () {
    Image::factory()->for($this->user)->create();

    $this->actingAs($this->user)->get(route('images.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('images.data.0.estimated_min_price', null)
            ->where('images.data.0.estimated_max_price', null)
            ->where('images.data.0.user_price', null));
});

test('only finished images are final', function (Status $status, bool $isFinal) {
    Image::factory()->for($this->user)->create(['status' => $status]);

    $this->actingAs($this->user)->get(route('images.index'))
        ->assertInertia(fn (Assert $page) => $page->where('images.data.0.is_final', $isFinal));
})->with([
    'pending' => [Status::PENDING, false],
    'queued' => [Status::QUEUED, false],
    'processing' => [Status::PROCESSING, false],
    'succeeded' => [Status::SUCCEEDED, true],
    'failed' => [Status::FAILED, true],
]);

test('dates include the time zone', function () {
    Image::factory()->for($this->user)->create(['created_at' => '2026-11-27 12:00:00']);

    $this->actingAs($this->user)->get(route('images.index'))
        ->assertInertia(fn (Assert $page) => $page->where(
            'images.data.0.created_at',
            fn (string $date) => preg_match('/(Z|\+00:00)$/', $date) === 1,
        ));
});

test('images are filtered', function (array $filters) {
    $matching = Image::factory()->for($this->user)->create([
        'status' => Status::SUCCEEDED,
        'quality' => Quality::HIGH,
        'size' => Size::PORTRAIT,
    ]);
    Image::factory()->for($this->user)->create([
        'status' => Status::FAILED,
        'quality' => Quality::LOW,
        'size' => Size::SQUARE,
    ]);
    Image::factory()->create(['status' => Status::SUCCEEDED, 'quality' => Quality::HIGH, 'size' => Size::PORTRAIT]);

    $this->actingAs($this->user)->get(route('images.index', $filters))
        ->assertInertia(fn (Assert $page) => $page
            ->has('images.data', 1)
            ->where('images.data.0.id', $matching->id)
            ->where('filters', ['status' => null, 'quality' => null, 'size' => null, ...$filters]));
})->with([
    'status' => [['status' => 'succeeded']],
    'quality' => [['quality' => 'high']],
    'size' => [['size' => '1024x1536']],
    'all together' => [['status' => 'succeeded', 'quality' => 'high', 'size' => '1024x1536']],
]);

test('every filter must match', function () {
    Image::factory()->for($this->user)->create(['status' => Status::SUCCEEDED, 'quality' => Quality::LOW]);
    Image::factory()->for($this->user)->create(['status' => Status::FAILED, 'quality' => Quality::HIGH]);

    $this->actingAs($this->user)->get(route('images.index', ['status' => 'succeeded', 'quality' => 'high']))
        ->assertInertia(fn (Assert $page) => $page->has('images.data', 0));
});

test('empty filters show all images', function () {
    Image::factory()->for($this->user)->count(2)->create();

    $this->actingAs($this->user)->get('/images?status=&quality=&size=')
        ->assertInertia(fn (Assert $page) => $page
            ->has('images.data', 2)
            ->has('statuses', 5)
            ->has('qualities', 3)
            ->has('sizes', 3));
});

test('pagination keeps the filters', function () {
    Image::factory()->for($this->user)->count(16)->create(['status' => Status::FAILED]);

    $this->actingAs($this->user)->get(route('images.index', ['status' => 'failed']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('images.meta.total', 16)
            ->where('images.links.next', fn (string $url) => str_contains($url, 'status=failed') && str_contains($url, 'page=2')));
});

test('invalid filters lead to the unfiltered list', function (array $filters) {
    $url = route('images.index', $filters);

    $this->actingAs($this->user)->from($url)->get($url)->assertRedirect(route('images.index'));
})->with([
    'unknown status' => [['status' => 'abc']],
    'unknown quality' => [['quality' => 'abc']],
    'unknown size' => [['size' => 'abc']],
    'status is an array' => [['status' => ['failed']]],
]);
