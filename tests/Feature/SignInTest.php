<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    $this->withoutVite();
});

test('a guest can open the sign in page', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/SignIn')->where('auth.user', null));
});

test('a signed in user is sent away from the sign in page', function () {
    $this->actingAs(User::factory()->create())->get(route('login'))->assertRedirect(route('home'));
});

test('a user signs in with a correct password', function () {
    $user = User::factory()->create();
    $this->get(route('login'));
    $sessionId = session()->getId();

    $this->post(route('session.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('images.create'));

    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($sessionId);
});

test('a user returns to the page that required signing in', function () {
    $user = User::factory()->create();
    $this->get(route('images.index'))->assertRedirect(route('login'));

    $this->post(route('session.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('images.index'));
});

test('wrong credentials are refused without revealing which one is wrong', function (string $email, string $password) {
    User::factory()->create(['email' => 'user@example.com']);

    $this->from(route('login'))
        ->post(route('session.store'), ['email' => $email, 'password' => $password])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => 'The provided credentials do not match our records.'])
        ->assertSessionHasInput('email', $email)
        ->assertSessionMissing('_old_input.password');

    $this->assertGuest();
})->with([
    'wrong password' => ['user@example.com', 'wrong-password'],
    'unknown email' => ['nobody@example.com', 'password'],
]);

test('email and password are required', function () {
    $this->post(route('session.store'), [])->assertSessionHasErrors(['email', 'password']);

    $this->assertGuest();
});

test('an invalid email is refused', function () {
    $this->post(route('session.store'), ['email' => 'not-an-email', 'password' => 'password'])
        ->assertSessionHasErrors('email');
});

test('the eleventh attempt in a minute is refused with 429', function () {
    foreach (range(1, 10) as $attempt) {
        $this->post(route('session.store'), ['email' => 'a@example.com', 'password' => 'wrong'])->assertRedirect();
    }

    $this->post(route('session.store'), ['email' => 'a@example.com', 'password' => 'wrong'])->assertTooManyRequests();

    $this->travel(61)->seconds();
    $this->post(route('session.store'), ['email' => 'a@example.com', 'password' => 'wrong'])->assertRedirect();
});
