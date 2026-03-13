<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        Location::firstOrCreate(
            ['name' => 'Main Kennel'],
            [
                'address' => '123 Main St',
                'timezone' => 'America/Chicago',
                'active' => true,
            ],
        );
    }
}
