<?php

use App\Models\CompatibilityGroup;
use App\Models\DailyRosterEntry;
use App\Models\Location;
use App\Models\PlaytimeRule;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\SkipReason;
use App\Models\User;
use App\Notifications\MissedPlaytimeNotification;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'super-admin']);
    Role::firstOrCreate(['name' => 'manager']);
});

test('missed playtime command sends alerts for dogs without enough playtime', function () {
    Notification::fake();

    $location = Location::factory()->create(['timezone' => 'UTC']);
    $roomType = RoomType::factory()->create(['location_id' => $location->id]);
    $room = Room::factory()->create([
        'location_id' => $location->id,
        'room_type_id' => $roomType->id,
    ]);
    PlaytimeRule::create([
        'room_type_id' => $roomType->id,
        'compatibility_group_id' => null,
        'sessions_per_day' => 2,
        'minutes_per_session' => 30,
    ]);

    $today = '2026-03-13';
    $this->travelTo(\Carbon\Carbon::parse("{$today} 18:00:00", 'UTC'));

    $entry = DailyRosterEntry::factory()->create([
        'location_id' => $location->id,
        'date' => $today,
        'room_id' => $room->id,
    ]);

    $group = CompatibilityGroup::factory()->create(['location_id' => $location->id]);
    $entry->compatibilityGroups()->attach($group->id);

    $manager = User::factory()->create();
    $manager->assignRole('manager');

    $this->artisan('playtime:check-missed')->assertSuccessful();

    Notification::assertSentTo($manager, MissedPlaytimeNotification::class);
});

test('missed playtime command does not alert when dog has skip', function () {
    Notification::fake();

    $location = Location::factory()->create(['timezone' => 'UTC']);
    $roomType = RoomType::factory()->create(['location_id' => $location->id]);
    $room = Room::factory()->create([
        'location_id' => $location->id,
        'room_type_id' => $roomType->id,
    ]);
    PlaytimeRule::create([
        'room_type_id' => $roomType->id,
        'compatibility_group_id' => null,
        'sessions_per_day' => 2,
        'minutes_per_session' => 30,
    ]);

    $today = '2026-03-13';
    $this->travelTo(\Carbon\Carbon::parse("{$today} 18:00:00", 'UTC'));

    $entry = DailyRosterEntry::factory()->create([
        'location_id' => $location->id,
        'date' => $today,
        'room_id' => $room->id,
    ]);

    $group = CompatibilityGroup::factory()->create(['location_id' => $location->id]);
    $entry->compatibilityGroups()->attach($group->id);

    $reason = SkipReason::factory()->create();
    $entry->skips()->create([
        'skip_reason_id' => $reason->id,
        'skipped_by' => User::factory()->create()->id,
    ]);

    $manager = User::factory()->create();
    $manager->assignRole('manager');

    $this->artisan('playtime:check-missed')->assertSuccessful();

    Notification::assertNotSentTo($manager, MissedPlaytimeNotification::class);
});

test('missed playtime command does not run before 5 PM local time', function () {
    Notification::fake();

    $location = Location::factory()->create(['timezone' => 'UTC']);
    $roomType = RoomType::factory()->create(['location_id' => $location->id]);
    $room = Room::factory()->create([
        'location_id' => $location->id,
        'room_type_id' => $roomType->id,
    ]);
    PlaytimeRule::create([
        'room_type_id' => $roomType->id,
        'compatibility_group_id' => null,
        'sessions_per_day' => 2,
        'minutes_per_session' => 30,
    ]);

    $today = '2026-03-13';
    $this->travelTo(\Carbon\Carbon::parse("{$today} 14:00:00", 'UTC'));

    $entry = DailyRosterEntry::factory()->create([
        'location_id' => $location->id,
        'date' => $today,
        'room_id' => $room->id,
    ]);

    $group = CompatibilityGroup::factory()->create(['location_id' => $location->id]);
    $entry->compatibilityGroups()->attach($group->id);

    $manager = User::factory()->create();
    $manager->assignRole('manager');

    $this->artisan('playtime:check-missed')->assertSuccessful();

    Notification::assertNothingSent();
});
