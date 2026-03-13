<?php

namespace Database\Factories;

use App\Models\DailyRosterEntry;
use App\Models\Skip;
use App\Models\SkipReason;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Skip>
 */
class SkipFactory extends Factory
{
    public function definition(): array
    {
        return [
            'roster_entry_id' => DailyRosterEntry::factory(),
            'skip_reason_id' => SkipReason::factory(),
            'skipped_by' => User::factory(),
            'notes' => fake()->optional(0.5)->sentence(),
        ];
    }
}
