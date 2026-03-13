<?php

use App\Models\Location;
use App\Models\User;
use Livewire\Livewire;

test('locations page requires authentication', function () {
    $this->get(route('admin.locations'))->assertRedirect(route('login'));
});

test('locations page can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.locations'))->assertOk();
});

test('can create a location', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::admin.locations.index')
        ->call('create')
        ->set('name', 'Test Kennel')
        ->set('address', '123 Dog St')
        ->set('timezone', 'America/Denver')
        ->call('save');

    $this->assertDatabaseHas('locations', [
        'name' => 'Test Kennel',
        'address' => '123 Dog St',
        'timezone' => 'America/Denver',
        'active' => true,
    ]);
});

test('can edit a location', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create(['name' => 'Old Name']);

    Livewire::actingAs($user)
        ->test('pages::admin.locations.index')
        ->call('edit', $location->id)
        ->set('name', 'New Name')
        ->call('save');

    $this->assertDatabaseHas('locations', [
        'id' => $location->id,
        'name' => 'New Name',
    ]);
});

test('can toggle location active status', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create(['active' => true]);

    Livewire::actingAs($user)
        ->test('pages::admin.locations.index')
        ->call('toggleActive', $location->id);

    expect($location->fresh()->active)->toBeFalse();
});

test('name is required when creating a location', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::admin.locations.index')
        ->call('create')
        ->set('name', '')
        ->call('save')
        ->assertHasErrors(['name' => 'required']);
});
