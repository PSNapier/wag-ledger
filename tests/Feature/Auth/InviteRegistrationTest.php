<?php

use App\Models\Invite;
use App\Models\User;

test('registration requires a valid invite token', function () {
    $this->get(route('register'))->assertForbidden();
});

test('registration page renders with valid invite token', function () {
    $invite = Invite::factory()->create();

    $this->get(route('register', ['token' => $invite->token]))->assertOk();
});

test('registration fails with expired invite', function () {
    $invite = Invite::factory()->expired()->create();

    $this->get(route('register', ['token' => $invite->token]))->assertForbidden();
});

test('registration fails with already-accepted invite', function () {
    $invite = Invite::factory()->accepted()->create();

    $this->get(route('register', ['token' => $invite->token]))->assertForbidden();
});

test('user can register with valid invite', function () {
    $invite = Invite::factory()->create(['email' => 'newuser@example.com']);

    $response = $this->post(route('register.store'), [
        'name' => 'New User',
        'email' => 'newuser@example.com',
        'password' => 'password123!',
        'password_confirmation' => 'password123!',
        'invite_token' => $invite->token,
    ]);

    $response->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', ['email' => 'newuser@example.com']);
    expect($invite->fresh()->accepted_at)->not->toBeNull();
});

test('user cannot register without invite token', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'New User',
        'email' => 'newuser@example.com',
        'password' => 'password123!',
        'password_confirmation' => 'password123!',
    ]);

    $response->assertSessionHasErrors('invite_token');
});

test('invite assigns role to registered user', function () {
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'staff']);
    $invite = Invite::factory()->create([
        'email' => 'staff@example.com',
        'role_id' => $role->id,
    ]);

    $this->post(route('register.store'), [
        'name' => 'Staff User',
        'email' => 'staff@example.com',
        'password' => 'password123!',
        'password_confirmation' => 'password123!',
        'invite_token' => $invite->token,
    ]);

    $user = User::where('email', 'staff@example.com')->first();
    expect($user->hasRole('staff'))->toBeTrue();
});
