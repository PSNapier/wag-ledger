<?php

use App\Models\DailyRosterEntry;
use App\Models\Location;
use App\Models\User;
use Livewire\Livewire;

test('history page requires authentication', function () {
    $this->get(route('admin.history'))->assertRedirect(route('login'));
});

test('history page can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.history'))->assertOk();
});

test('shows message when no location selected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.history'))
        ->assertOk()
        ->assertSee('Please select a location');
});

test('displays entries for selected date', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();
    $entry = DailyRosterEntry::factory()->for($location)->create([
        'dog_name' => 'Rex',
        'date' => now(),
    ]);

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.history.index')
        ->set('date', now()->toDateString())
        ->assertSee('Rex');
});

test('viewDog opens modal with selected entry', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();
    $entry = DailyRosterEntry::factory()->for($location)->create(['dog_name' => 'Buddy']);

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    $component = Livewire::actingAs($user)
        ->test('pages::admin.history.index')
        ->set('date', now()->toDateString())
        ->call('viewDog', $entry->id);

    expect($component->get('showDogModal'))->toBeTrue();
    expect($component->get('selectedEntryId'))->toBe($entry->id);
});

test('exportCsv returns download response', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();
    DailyRosterEntry::factory()->for($location)->create(['date' => now()]);

    $this->actingAs($user)->session(['current_location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test('pages::admin.history.index')
        ->set('date', now()->toDateString())
        ->call('exportCsv')
        ->assertFileDownloaded('history-'.now()->toDateString().'.csv');
});
