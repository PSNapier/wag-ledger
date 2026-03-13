<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'manage-locations',
            'manage-roles',
            'manage-users',
            'manage-rooms',
            'manage-playtime-rules',
            'manage-addons',
            'manage-skip-reasons',
            'manage-compatibility-groups',
            'upload-csv',
            'manage-roster',
            'punch-times',
            'skip-dogs',
            'add-session-notes',
            'view-reports',
            'export-reports',
            'manage-alerts',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $superAdmin = Role::firstOrCreate(['name' => 'super-admin']);
        $superAdmin->syncPermissions($permissions);

        $manager = Role::firstOrCreate(['name' => 'manager']);
        $manager->syncPermissions(
            collect($permissions)->reject(fn (string $p) => in_array($p, ['manage-locations', 'manage-roles']))->all()
        );

        $staff = Role::firstOrCreate(['name' => 'staff']);
        $staff->syncPermissions([
            'punch-times',
            'skip-dogs',
            'add-session-notes',
            'view-reports',
        ]);
    }
}
