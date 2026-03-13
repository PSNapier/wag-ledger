<?php

namespace Database\Factories;

use App\Models\CompatibilityGroup;
use App\Models\DailyRosterEntry;
use App\Models\PlaySession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlaySession>
 */
class PlaySessionFactory extends Factory
{
    public function definition(): array
    {
        $checkedIn = now()->subMinutes(fake()->numberBetween(10, 60));

        return [
            'roster_entry_id' => DailyRosterEntry::factory(),
            'compatibility_group_id' => CompatibilityGroup::factory(),
            'checked_in_at' => $checkedIn,
            'checked_out_at' => $checkedIn->copy()->addMinutes(fake()->numberBetween(15, 45)),
            'checked_in_by' => User::factory(),
            'checked_out_by' => User::factory(),
            'notes' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => [
            'checked_out_at' => null,
            'checked_out_by' => null,
        ]);
    }
}
