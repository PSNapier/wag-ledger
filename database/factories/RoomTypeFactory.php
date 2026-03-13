<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\RoomType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomType>
 */
class RoomTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'name' => fake()->randomElement(['Indoor', 'Patio', 'Suite', 'Premium']),
            'active' => true,
        ];
    }
}
