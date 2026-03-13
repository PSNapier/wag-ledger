<?php

namespace Database\Factories;

use App\Models\DailyRosterEntry;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyRosterEntry>
 */
class DailyRosterEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'date' => now()->toDateString(),
            'dog_name' => fake()->firstName() . ' the ' . fake()->randomElement(['Lab', 'Poodle', 'Husky']),
            'owner_name' => fake()->name(),
            'lodging_number' => fake()->numerify('R-###'),
            'room_id' => null,
            'notes' => null,
            'csv_row_id' => null,
        ];
    }
}
