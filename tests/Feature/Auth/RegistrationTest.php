<?php

use App\Models\Invite;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyFeature(Features::registration());
});

test('registration screen requires invite token', function () {
    $this->get(route('register'))->assertForbidden();
});

test('registration screen can be rendered with valid invite', function () {
    $invite = Invite::factory()->create();

    $this->get(route('register', ['token' => $invite->token]))->assertOk();
});

test('new users can register with valid invite', function () {
    $invite = Invite::factory()->create(['email' => 'test@example.com']);

    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'invite_token' => $invite->token,
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});
