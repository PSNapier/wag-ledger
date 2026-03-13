<?php

namespace Database\Factories;

use App\Models\CsvImport;
use App\Models\CsvRow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CsvRow>
 */
class CsvRowFactory extends Factory
{
    public function definition(): array
    {
        return [
            'csv_import_id' => CsvImport::factory(),
            'dog_name' => fake()->firstName() . ' the ' . fake()->randomElement(['Lab', 'Poodle', 'Husky', 'Beagle']),
            'compatibility_text' => fake()->randomElement(['Large', 'Small', 'Solos']),
            'owner_name' => fake()->name(),
            'start_date' => now()->subDays(fake()->numberBetween(0, 7)),
            'end_date' => now()->addDays(fake()->numberBetween(1, 14)),
            'notes' => fake()->optional(0.3)->sentence(),
            'lodging_number' => fake()->numerify('R-###'),
        ];
    }
}
