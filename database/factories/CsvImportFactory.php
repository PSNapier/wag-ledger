<?php

namespace Database\Factories;

use App\Models\CsvImport;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CsvImport>
 */
class CsvImportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'original_filename' => fake()->word() . '.csv',
            'uploaded_by' => User::factory(),
            'row_count' => fake()->numberBetween(10, 300),
            'imported_at' => now(),
        ];
    }
}
