<?php

namespace Database\Factories;

use App\Models\PlaytimeAddon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlaytimeAddon>
 */
class PlaytimeAddonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Group Play', 'Extra Hour', 'All Day 9-3']),
            'additional_minutes' => fake()->randomElement([60, 120, 360]),
            'active' => true,
            'sort_order' => 0,
        ];
    }
}
