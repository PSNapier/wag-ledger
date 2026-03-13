<?php

use App\Models\CompatibilityGroup;
use App\Models\CsvImport;
use App\Models\CsvRow;
use App\Models\DailyRosterEntry;
use App\Models\Location;
use App\Models\PlaytimeAddon;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Livewire\Livewire;

test('roster page requires authentication', function () {
    $this->get(route('admin.roster'))->assertRedirect(route('login'));
});

test('roster page can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.roster'))->assertOk();
});

test('shows message when no location selected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.roster'))
        ->assertOk()
        ->assertSee('Please select a location');
});

test('can add dog manually', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();
    $roomType = RoomType::factory()->for($location)->create();
    $room = Room::factory()->for($location)->for($roomType)->create(['number' => '101']);

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.roster.index')
        ->set('date', now()->toDateString())
        ->call('addManual')
        ->set('dogName', 'Buddy the Lab')
        ->set('ownerName', 'Jane Doe')
        ->set('lodgingNumber', '101')
        ->set('roomId', $room->id)
        ->call('saveManual');

    $this->assertDatabaseHas('daily_roster_entries', [
        'location_id' => $location->id,
        'dog_name' => 'Buddy the Lab',
        'owner_name' => 'Jane Doe',
        'lodging_number' => '101',
        'room_id' => $room->id,
    ]);
});

test('can add dog with compatibility groups and addons', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();
    $group = CompatibilityGroup::factory()->for($location)->create(['name' => 'Large']);
    $addon = PlaytimeAddon::factory()->create(['active' => true]);

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.roster.index')
        ->set('date', now()->toDateString())
        ->call('addManual')
        ->set('dogName', 'Max')
        ->set('selectedCompatibilityGroups', [$group->id])
        ->set('selectedAddons', [$addon->id])
        ->call('saveManual');

    $entry = DailyRosterEntry::where('dog_name', 'Max')->first();
    expect($entry)->not->toBeNull();
    expect($entry->compatibilityGroups->pluck('id')->toArray())->toContain($group->id);
    expect($entry->addons->pluck('id')->toArray())->toContain($addon->id);
});

test('can remove roster entry', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();
    $entry = DailyRosterEntry::factory()->for($location)->create();

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.roster.index')
        ->set('date', $entry->date->toDateString())
        ->call('removeEntry', $entry->id);

    $this->assertDatabaseMissing('daily_roster_entries', ['id' => $entry->id]);
});

test('dog name is required when adding manually', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.roster.index')
        ->call('addManual')
        ->set('dogName', '')
        ->call('saveManual')
        ->assertHasErrors(['dogName' => 'required']);
});

test('can import from CSV', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();
    $roomType = RoomType::factory()->for($location)->create();
    $room = Room::factory()->for($location)->for($roomType)->create(['number' => '202']);
    $group = CompatibilityGroup::factory()->for($location)->create(['name' => 'Small']);

    $csvImport = CsvImport::factory()->for($location)->create(['imported_at' => now()]);
    $csvRow = CsvRow::factory()->for($csvImport)->create([
        'dog_name' => 'Imported Dog',
        'owner_name' => 'Import Owner',
        'lodging_number' => '202',
        'compatibility_text' => 'Small',
    ]);

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.roster.index')
        ->set('date', now()->toDateString())
        ->call('openImportModal')
        ->set('availableImportId', $csvImport->id)
        ->set('selectedImportRows', [$csvRow->id])
        ->call('importFromCsv');

    $this->assertDatabaseHas('daily_roster_entries', [
        'location_id' => $location->id,
        'dog_name' => 'Imported Dog',
        'owner_name' => 'Import Owner',
        'lodging_number' => '202',
        'room_id' => $room->id,
    ]);
});
