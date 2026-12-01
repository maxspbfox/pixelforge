<?php

use App\Enums\Status;
use App\Jobs\GenerateImage;
use App\Models\Image;
use App\Models\User;
use App\Services\APIService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'pixelforge.url' => 'https://pixelforge.test/v1',
        'pixelforge.markup_percentage' => 25,
    ]);

    $outputTokens = ['1024x1024' => 1100, '1536x1024' => 1650, '1024x1536' => 1650];

    Http::preventStrayRequests();
    Http::fake(['pixelforge.test/v1/pricing' => Http::response([
        'rates' => [
            'input_text_tokens' => '5.00',
            'input_image_tokens' => '10.00',
            'output_tokens' => '40.00',
            'reasoning_tokens' => '12.50',
        ],
        'tokens' => [
            'characters_per_text_token' => 4,
            'text_token_variance' => 0.15,
            'per_reference_image' => 765,
            'output' => ['low' => $outputTokens, 'medium' => $outputTokens, 'high' => $outputTokens],
            'reasoning' => [
                'low' => ['min' => 0, 'max' => 500],
                'medium' => ['min' => 200, 'max' => 2000],
                'high' => ['min' => 1000, 'max' => 8000],
            ],
        ],
    ])]);
    Queue::fake();

    config(['inertia.ssr.enabled' => false]);
    $this->withoutVite();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function imageInput(array $overrides = []): array
{
    return [
        'prompt' => 'A lighthouse on a cliff',
        'size' => '1024x1024',
        'quality' => 'medium',
        'reference_images' => [],
        ...$overrides,
    ];
}

test('the create page shows an estimate', function (array $query) {
    $this->get(route('images.create', $query))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Images/Create')
            ->has('sizes', 3)
            ->has('qualities', 3)
            ->has('estimatePrices.min')
            ->has('estimatePrices.max'));
})->with([
    'without parameters' => [[]],
    'with valid parameters' => [['prompt' => 'A cat', 'size' => '1536x1024', 'quality' => 'high', 'reference_images' => ['https://example.com/a.png']]],
]);

test('invalid parameters of the create page do not break it', function (array $query) {
    $url = route('images.create', $query);

    $this->from($url)->get($url)->assertRedirect(route('images.create'));
    $this->get(route('images.create'))->assertOk();
})->with([
    'unknown size' => [['size' => 'abc']],
    'unknown quality' => [['quality' => 'abc']],
    'size is an array' => [['size' => ['1024x1024']]],
    'quality is an array' => [['quality' => ['low']]],
    'prompt is an array' => [['prompt' => ['A cat']]],
    'reference images are a string' => [['reference_images' => 'https://example.com/a.png']],
]);

test('a valid image is stored and queued', function (array $overrides) {
    $this->post(route('images.store'), imageInput($overrides))
        ->assertRedirect(route('images.index'))
        ->assertSessionHasNoErrors();

    $image = Image::sole();

    expect($image)
        ->user_id->toBe($this->user->id)
        ->status->toBe(Status::PENDING)
        ->estimated_min_price_nano->toBeGreaterThan(0)
        ->estimated_max_price_nano->toBeGreaterThan($image->estimated_min_price_nano);
    Queue::assertPushed(GenerateImage::class, fn (GenerateImage $job) => $job->uniqueId() === $image->id);
})->with([
    'without reference images' => [[]],
    'reference images are null' => [['reference_images' => null]],
    'four reference images' => [['reference_images' => array_fill(0, 4, 'https://example.com/a.png')]],
    'http reference image' => [['reference_images' => ['http://example.com/a.png']]],
    'longest prompt' => [['prompt' => str_repeat('я', 4000)]],
]);

test('reference images may be omitted', function () {
    $input = imageInput();
    unset($input['reference_images']);

    $this->post(route('images.store'), $input)->assertSessionHasNoErrors();

    expect(Image::count())->toBe(1);
});

test('an invalid image is neither stored nor queued', function (array $overrides, string $field) {
    $this->post(route('images.store'), imageInput($overrides))->assertSessionHasErrors($field);

    expect(Image::count())->toBe(0);
    Queue::assertNothingPushed();
})->with([
    'no prompt' => [['prompt' => ''], 'prompt'],
    'too long prompt' => [['prompt' => str_repeat('a', 4001)], 'prompt'],
    'no size' => [['size' => null], 'size'],
    'unknown size' => [['size' => 'abc'], 'size'],
    'no quality' => [['quality' => null], 'quality'],
    'unknown quality' => [['quality' => 'abc'], 'quality'],
    'five reference images' => [['reference_images' => array_fill(0, 5, 'https://example.com/a.png')], 'reference_images'],
    'ftp reference image' => [['reference_images' => ['ftp://example.com/a.png']], 'reference_images.0'],
    'reference image is not a link' => [['reference_images' => ['a.png']], 'reference_images.0'],
]);

test('an estimate is shown for input that is too long to be stored', function (array $query) {
    $this->get(route('images.create', $query))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('estimatePrices.max'));
})->with([
    'too long prompt' => [['prompt' => str_repeat('a', 4001)]],
    'five reference images' => [['reference_images' => array_fill(0, 5, 'https://example.com/a.png')]],
]);

test('images can be created while the pricing is unavailable', function () {
    Exceptions::fake();
    $this->get(route('images.create'))->assertOk();
    Cache::forget(APIService::PRICES_CACHE_KEY);
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake(['pixelforge.test/v1/pricing' => Http::response('', 503)]);

    $this->get(route('images.create'))->assertOk();
    Cache::forget(APIService::PRICES_CACHE_KEY);
    $this->post(route('images.store'), imageInput())->assertRedirect(route('images.index'));

    expect(Image::sole()->estimated_max_price_nano)->toBeGreaterThan(0);
});

test('a guest cannot open the create page', function () {
    Auth::logout();

    $this->get(route('images.create'))->assertRedirect(route('login'));
});

test('a guest cannot store an image', function () {
    Auth::logout();

    $this->post(route('images.store'), imageInput())->assertRedirect(route('login'));

    expect(Image::count())->toBe(0);
    Queue::assertNothingPushed();
});

test('an image cannot be stored for another user or with a chosen price', function () {
    $other = User::factory()->create();

    $this->post(route('images.store'), imageInput([
        'user_id' => $other->id,
        'status' => 'succeeded',
        'user_price_nano' => 0,
        'pixelforge_id' => 'gen_stolen',
    ]))->assertRedirect(route('images.index'));

    expect(Image::sole())
        ->user_id->toBe($this->user->id)
        ->status->toBe(Status::PENDING)
        ->user_price_nano->toBeNull()
        ->pixelforge_id->toBeNull();
});
