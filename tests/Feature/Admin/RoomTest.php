<?php

use App\Models\Location;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Livewire\Livewire;

test('rooms page requires authentication', function () {
    $this->get(route('admin.rooms'))->assertRedirect(route('login'));
});

test('rooms page can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.rooms'))->assertOk();
});

test('shows message when no location selected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.rooms'))
        ->assertOk()
        ->assertSee('Please select a location');
});

test('can create a room', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();
    $roomType = RoomType::factory()->for($location)->create();

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.rooms.index')
        ->call('create')
        ->set('number', '101')
        ->set('roomTypeId', $roomType->id)
        ->set('active', true)
        ->call('save');

    $this->assertDatabaseHas('rooms', [
        'location_id' => $location->id,
        'room_type_id' => $roomType->id,
        'number' => '101',
        'active' => true,
    ]);
});

test('can edit a room', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();
    $roomType = RoomType::factory()->for($location)->create();
    $room = Room::factory()->for($location)->for($roomType)->create(['number' => 'Old-101']);
    $newRoomType = RoomType::factory()->for($location)->create();

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.rooms.index')
        ->call('edit', $room->id)
        ->set('number', 'New-102')
        ->set('roomTypeId', $newRoomType->id)
        ->call('save');

    $this->assertDatabaseHas('rooms', [
        'id' => $room->id,
        'number' => 'New-102',
        'room_type_id' => $newRoomType->id,
    ]);
});

test('can toggle room active status', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();
    $roomType = RoomType::factory()->for($location)->create();
    $room = Room::factory()->for($location)->for($roomType)->create(['active' => true]);

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.rooms.index')
        ->call('toggleActive', $room->id);

    expect($room->fresh()->active)->toBeFalse();
});

test('number and room type are required when creating a room', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.rooms.index')
        ->call('create')
        ->set('number', '')
        ->set('roomTypeId', null)
        ->call('save')
        ->assertHasErrors(['number' => 'required', 'roomTypeId' => 'required']);
});
