<?php

use App\Models\CompatibilityGroup;
use App\Models\DailyRosterEntry;
use App\Models\Location;
use App\Models\PlaySession;
use App\Models\SkipReason;
use App\Models\User;
use Livewire\Livewire;

function setupYardContext(): array
{
    $location = Location::factory()->create();
    $user = User::factory()->create();
    $group = CompatibilityGroup::factory()->create(['location_id' => $location->id, 'name' => 'Large']);
    $entry = DailyRosterEntry::factory()->create([
        'location_id' => $location->id,
        'date' => now()->toDateString(),
        'dog_name' => 'Buddy',
    ]);
    $entry->compatibilityGroups()->attach($group->id);

    session(['current_location_id' => $location->id]);

    return [$location, $user, $group, $entry];
}

test('yard page requires authentication', function () {
    $this->get(route('yard'))->assertRedirect(route('login'));
});

test('yard page can be rendered', function () {
    $user = User::factory()->create();
    $location = Location::factory()->create();
    CompatibilityGroup::factory()->create(['location_id' => $location->id]);

    session(['current_location_id' => $location->id]);

    $this->actingAs($user)->get(route('yard'))->assertOk();
});

test('can check in a dog', function () {
    [$location, $user, $group, $entry] = setupYardContext();

    Livewire::actingAs($user)
        ->test('pages::yard.index', ['groupId' => $group->id])
        ->call('checkIn', $entry->id);

    $this->assertDatabaseHas('play_sessions', [
        'roster_entry_id' => $entry->id,
        'compatibility_group_id' => $group->id,
        'checked_in_by' => $user->id,
    ]);
});

test('can check out a dog', function () {
    [$location, $user, $group, $entry] = setupYardContext();

    PlaySession::create([
        'roster_entry_id' => $entry->id,
        'compatibility_group_id' => $group->id,
        'checked_in_at' => now()->subMinutes(30),
        'checked_in_by' => $user->id,
    ]);

    Livewire::actingAs($user)
        ->test('pages::yard.index', ['groupId' => $group->id])
        ->call('checkOut', $entry->id);

    $session = PlaySession::where('roster_entry_id', $entry->id)->first();
    expect($session->checked_out_at)->not->toBeNull();
    expect($session->checked_out_by)->toBe($user->id);
});

test('cannot double check in', function () {
    [$location, $user, $group, $entry] = setupYardContext();

    PlaySession::create([
        'roster_entry_id' => $entry->id,
        'compatibility_group_id' => $group->id,
        'checked_in_at' => now()->subMinutes(5),
        'checked_in_by' => $user->id,
    ]);

    Livewire::actingAs($user)
        ->test('pages::yard.index', ['groupId' => $group->id])
        ->call('checkIn', $entry->id);

    expect(PlaySession::where('roster_entry_id', $entry->id)->count())->toBe(1);
});

test('can skip a dog', function () {
    [$location, $user, $group, $entry] = setupYardContext();
    $reason = SkipReason::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::yard.index', ['groupId' => $group->id])
        ->call('openSkipModal', $entry->id)
        ->set('skipReasonId', $reason->id)
        ->set('skipNotes', 'Too spicy today')
        ->call('saveSkip');

    $this->assertDatabaseHas('skips', [
        'roster_entry_id' => $entry->id,
        'skip_reason_id' => $reason->id,
        'skipped_by' => $user->id,
        'notes' => 'Too spicy today',
    ]);
});

test('can add notes to a session', function () {
    [$location, $user, $group, $entry] = setupYardContext();

    $session = PlaySession::create([
        'roster_entry_id' => $entry->id,
        'compatibility_group_id' => $group->id,
        'checked_in_at' => now()->subMinutes(30),
        'checked_out_at' => now(),
        'checked_in_by' => $user->id,
        'checked_out_by' => $user->id,
    ]);

    Livewire::actingAs($user)
        ->test('pages::yard.index', ['groupId' => $group->id])
        ->call('openNotesModal', $entry->id, $session->id)
        ->set('sessionNotes', 'Played well with Fifi')
        ->call('saveNotes');

    expect($session->fresh()->notes)->toBe('Played well with Fifi');
});

test('can switch between groups', function () {
    [$location, $user, $group, $entry] = setupYardContext();
    $group2 = CompatibilityGroup::factory()->create(['location_id' => $location->id, 'name' => 'Small']);

    Livewire::actingAs($user)
        ->test('pages::yard.index', ['groupId' => $group->id])
        ->call('switchGroup', $group2->id)
        ->assertSet('groupId', $group2->id);
});
