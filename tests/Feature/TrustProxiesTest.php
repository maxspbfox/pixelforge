<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('links use the scheme and host of the proxy', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('login'), [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'pixelforge.example',
            'X-Forwarded-Port' => '443',
        ])
        ->assertRedirect('https://pixelforge.example');
});

test('sign in attempts are limited for every visitor behind the proxy separately', function () {
    $input = ['email' => 'a@example.com', 'password' => 'wrong'];

    foreach (range(1, 10) as $attempt) {
        $this->post(route('session.store'), $input, ['X-Forwarded-For' => '203.0.113.1'])->assertRedirect();
    }

    $this->post(route('session.store'), $input, ['X-Forwarded-For' => '203.0.113.1'])->assertTooManyRequests();
    $this->post(route('session.store'), $input, ['X-Forwarded-For' => '203.0.113.2'])->assertRedirect();
});
