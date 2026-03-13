<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            LocationSeeder::class,
        ]);

        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $user->assignRole('super-admin');

        $location = Location::first();
        if ($location) {
            $user->locations()->attach($location->id, ['is_primary' => true]);
        }

        $this->call(DevUserSeeder::class);
    }
}
