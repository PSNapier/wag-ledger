<?php

use App\Models\Location;
use App\Models\RoomType;
use App\Models\User;
use Livewire\Livewire;

test('room types page requires authentication', function () {
    $this->get(route('admin.room-types'))->assertRedirect(route('login'));
});

test('room types page can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.room-types'))->assertOk();
});

test('shows message when no location selected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.room-types'))
        ->assertOk()
        ->assertSee('Please select a location');
});

test('can create a room type', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.room-types.index')
        ->call('create')
        ->set('name', 'Standard')
        ->set('active', true)
        ->call('save');

    $this->assertDatabaseHas('room_types', [
        'location_id' => $location->id,
        'name' => 'Standard',
        'active' => true,
    ]);
});

test('can edit a room type', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();
    $roomType = RoomType::factory()->for($location)->create(['name' => 'Old Name']);

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.room-types.index')
        ->call('edit', $roomType->id)
        ->set('name', 'New Name')
        ->call('save');

    $this->assertDatabaseHas('room_types', [
        'id' => $roomType->id,
        'name' => 'New Name',
    ]);
});

test('can toggle room type active status', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();
    $roomType = RoomType::factory()->for($location)->create(['active' => true]);

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.room-types.index')
        ->call('toggleActive', $roomType->id);

    expect($roomType->fresh()->active)->toBeFalse();
});

test('name is required when creating a room type', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.room-types.index')
        ->call('create')
        ->set('name', '')
        ->call('save')
        ->assertHasErrors(['name' => 'required']);
});
