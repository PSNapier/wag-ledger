<?php

namespace Database\Factories;

use App\Models\CompatibilityGroup;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompatibilityGroup>
 */
class CompatibilityGroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'name' => fake()->randomElement(['Large', 'Small', 'Solos & Temp Tests']),
            'display_order' => fake()->numberBetween(0, 10),
            'active' => true,
        ];
    }
}
