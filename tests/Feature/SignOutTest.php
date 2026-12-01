<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a user signs out and loses the session', function () {
    $this->actingAs(User::factory()->create())
        ->withSession(['secret' => 'value'])
        ->delete(route('session.destroy'))
        ->assertRedirect(route('login'))
        ->assertSessionMissing('secret');

    $this->assertGuest();
});

test('a guest who signs out is sent to the sign in page', function () {
    $this->delete(route('session.destroy'))->assertRedirect(route('login'));
});
