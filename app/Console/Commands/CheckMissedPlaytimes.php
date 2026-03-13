<?php

namespace App\Console\Commands;

use App\Models\DailyRosterEntry;
use App\Models\Location;
use App\Models\MissedPlayAlert;
use App\Models\User;
use App\Notifications\MissedPlaytimeNotification;
use Illuminate\Console\Command;

class CheckMissedPlaytimes extends Command
{
    protected $signature = 'playtime:check-missed';

    protected $description = 'Check for dogs that missed their required playtime and alert managers';

    public function handle(): int
    {
        $locations = Location::where('active', true)->get();

        foreach ($locations as $location) {
            $localNow = now()->setTimezone($location->timezone);

            // Only run after 5 PM local time (end of business)
            if ($localNow->hour < 17) {
                continue;
            }

            $entries = DailyRosterEntry::query()
                ->where('location_id', $location->id)
                ->whereDate('date', $localNow->toDateString())
                ->with(['playSessions', 'skips', 'room.roomType', 'compatibilityGroups', 'addons'])
                ->get();

            $missedEntries = $entries->filter(function (DailyRosterEntry $entry) {
                if ($entry->skips->isNotEmpty()) {
                    return false;
                }

                $required = $entry->requiredPlaytimeMinutes();
                if ($required <= 0) {
                    return false;
                }

                return $entry->totalPlaytimeMinutes() < $required;
            });

            if ($missedEntries->isEmpty()) {
                continue;
            }

            // Check if we already sent an alert for this location/date
            $alreadySent = MissedPlayAlert::query()
                ->whereHas('rosterEntry', fn ($q) => $q->where('location_id', $location->id)->whereDate('date', $localNow->toDateString()))
                ->exists();

            if ($alreadySent) {
                continue;
            }

            $managers = User::role(['super-admin', 'manager'])->get();

            foreach ($missedEntries as $entry) {
                MissedPlayAlert::create([
                    'roster_entry_id' => $entry->id,
                    'sent_at' => now(),
                    'notified_users' => $managers->pluck('id')->all(),
                ]);
            }

            foreach ($managers as $manager) {
                $manager->notify(new MissedPlaytimeNotification($location, $missedEntries));
            }

            $this->info("Sent missed play alerts for {$location->name}: {$missedEntries->count()} dogs");
        }

        return self::SUCCESS;
    }
}
