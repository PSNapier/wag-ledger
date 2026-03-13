<?php

namespace Database\Factories;

use App\Models\SkipReason;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SkipReason>
 */
class SkipReasonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Grooming', 'Went Home', 'Spicy', 'Veterinary', 'Owner Request']),
            'active' => true,
            'sort_order' => 0,
        ];
    }
}
