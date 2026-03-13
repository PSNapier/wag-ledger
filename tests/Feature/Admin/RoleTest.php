<?php

use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'punch-times']);
    Permission::firstOrCreate(['name' => 'skip-dogs']);
});

test('roles page can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.roles'))->assertOk();
});

test('can create a role with permissions', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::admin.roles.index')
        ->call('create')
        ->set('name', 'custom-role')
        ->set('selectedPermissions', ['punch-times', 'skip-dogs'])
        ->call('save');

    $role = Role::where('name', 'custom-role')->first();
    expect($role)->not->toBeNull();
    expect($role->hasPermissionTo('punch-times'))->toBeTrue();
    expect($role->hasPermissionTo('skip-dogs'))->toBeTrue();
});

test('can edit a role', function () {
    $user = User::factory()->create();
    $role = Role::create(['name' => 'editable-role']);

    Livewire::actingAs($user)
        ->test('pages::admin.roles.index')
        ->call('edit', $role->id)
        ->set('name', 'renamed-role')
        ->set('selectedPermissions', ['punch-times'])
        ->call('save');

    expect($role->fresh()->name)->toBe('renamed-role');
    expect($role->fresh()->hasPermissionTo('punch-times'))->toBeTrue();
});

test('cannot delete super-admin role', function () {
    $user = User::factory()->create();
    $role = Role::firstOrCreate(['name' => 'super-admin']);

    Livewire::actingAs($user)
        ->test('pages::admin.roles.index')
        ->call('deleteRole', $role->id);

    expect(Role::where('name', 'super-admin')->exists())->toBeTrue();
});
