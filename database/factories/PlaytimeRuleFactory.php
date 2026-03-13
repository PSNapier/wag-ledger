<?php

namespace Database\Factories;

use App\Models\PlaytimeRule;
use App\Models\RoomType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlaytimeRule>
 */
class PlaytimeRuleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'room_type_id' => RoomType::factory(),
            'compatibility_group_id' => null,
            'sessions_per_day' => 2,
            'minutes_per_session' => 30,
        ];
    }
}
