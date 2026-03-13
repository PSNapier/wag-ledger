<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'number' => fake()->unique()->numerify('R-###'),
            'room_type_id' => RoomType::factory(),
            'active' => true,
        ];
    }
}
