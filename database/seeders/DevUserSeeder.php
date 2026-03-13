<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DevUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $email = config('dev.user_email');
        $password = config('dev.user_password');

        if (! $email || ! $password) {
            return;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Dev User',
                'password' => $password,
            ],
        );

        $user->syncRoles([Role::firstOrCreate(['name' => 'super-admin'])]);

        $location = Location::first();
        if ($location && ! $user->locations()->where('location_id', $location->id)->exists()) {
            $user->locations()->attach($location->id, ['is_primary' => true]);
        }
    }
}
