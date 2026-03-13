<?php

use App\Models\PlaytimeAddon;
use App\Models\User;
use Livewire\Livewire;

test('playtime addons page requires authentication', function () {
    $this->get(route('admin.playtime-addons'))->assertRedirect(route('login'));
});

test('playtime addons page can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.playtime-addons'))->assertOk();
});

test('can create a playtime addon', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::admin.playtime-addons.index')
        ->call('create')
        ->set('name', 'Extra 15 min')
        ->set('additionalMinutes', 15)
        ->set('sortOrder', 1)
        ->call('save');

    $this->assertDatabaseHas('playtime_addons', [
        'name' => 'Extra 15 min',
        'additional_minutes' => 15,
        'sort_order' => 1,
        'active' => true,
    ]);
});

test('can edit a playtime addon', function () {
    $user = User::factory()->create();
    $addon = PlaytimeAddon::factory()->create(['name' => 'Old Name', 'additional_minutes' => 30]);

    Livewire::actingAs($user)
        ->test('pages::admin.playtime-addons.index')
        ->call('edit', $addon->id)
        ->set('name', 'New Name')
        ->set('additionalMinutes', 45)
        ->call('save');

    $this->assertDatabaseHas('playtime_addons', [
        'id' => $addon->id,
        'name' => 'New Name',
        'additional_minutes' => 45,
    ]);
});

test('can toggle playtime addon active status', function () {
    $user = User::factory()->create();
    $addon = PlaytimeAddon::factory()->create(['active' => true]);

    Livewire::actingAs($user)
        ->test('pages::admin.playtime-addons.index')
        ->call('toggleActive', $addon->id);

    expect($addon->fresh()->active)->toBeFalse();
});

test('name is required when creating a playtime addon', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::admin.playtime-addons.index')
        ->call('create')
        ->set('name', '')
        ->call('save')
        ->assertHasErrors(['name' => 'required']);
});

test('additional minutes is required and must be at least 1', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::admin.playtime-addons.index')
        ->call('create')
        ->set('name', 'Test Addon')
        ->set('additionalMinutes', 0)
        ->call('save')
        ->assertHasErrors(['additionalMinutes' => 'min']);
});
