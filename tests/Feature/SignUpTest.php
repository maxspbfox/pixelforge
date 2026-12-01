<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    $this->withoutVite();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function signUpInput(array $overrides = []): array
{
    return [
        'name' => 'Sam',
        'email' => 'sam@example.com',
        'password' => 'correct-password',
        'password_confirmation' => 'correct-password',
        ...$overrides,
    ];
}

test('a guest can open the sign up page', function () {
    $this->get(route('sign-up.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/SignUp'));
});

test('a signed in user is sent away from the sign up page', function () {
    $this->actingAs(User::factory()->create())->get(route('sign-up.create'))->assertRedirect(route('home'));
});

test('a new user is created with a hashed password and signed in', function () {
    $this->post(route('sign-up.store'), signUpInput())->assertRedirect(route('images.create'));

    $user = User::sole();

    expect($user)
        ->name->toBe('Sam')
        ->email->toBe('sam@example.com');
    expect(Hash::check('correct-password', $user->password))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

test('an invalid registration creates no user', function (array $overrides, string $field) {
    $this->post(route('sign-up.store'), signUpInput($overrides))->assertSessionHasErrors($field);

    expect(User::count())->toBe(0);
    $this->assertGuest();
})->with([
    'no name' => [['name' => ''], 'name'],
    'too long name' => [['name' => str_repeat('a', 256)], 'name'],
    'no email' => [['email' => ''], 'email'],
    'invalid email' => [['email' => 'sam'], 'email'],
    'no password' => [['password' => ''], 'password'],
    'short password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
    'different confirmation' => [['password_confirmation' => 'other-password'], 'password'],
]);

test('an email can be registered only once', function () {
    User::factory()->create(['email' => 'sam@example.com']);

    $this->post(route('sign-up.store'), signUpInput())
        ->assertSessionHasErrors(['email' => 'The email has already been taken.']);

    expect(User::count())->toBe(1);
    $this->assertGuest();
});

test('the eleventh registration attempt in a minute is refused with 429', function () {
    foreach (range(1, 10) as $attempt) {
        $this->post(route('sign-up.store'), [])->assertRedirect();
    }

    $this->post(route('sign-up.store'), signUpInput())->assertTooManyRequests();

    expect(User::count())->toBe(0);
});
