<?php

use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

test('users page can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.users'))->assertOk();
});

test('can send an invite', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::admin.users.index')
        ->call('invite')
        ->set('inviteEmail', 'new@example.com')
        ->call('sendInvite');

    $this->assertDatabaseHas('invites', ['email' => 'new@example.com']);
});

test('can assign roles to a user', function () {
    $admin = User::factory()->create();
    $target = User::factory()->create();
    $role = Role::firstOrCreate(['name' => 'manager']);

    Livewire::actingAs($admin)
        ->test('pages::admin.users.index')
        ->call('editRoles', $target->id)
        ->set('selectedRoles', ['manager'])
        ->call('saveRoles');

    expect($target->fresh()->hasRole('manager'))->toBeTrue();
});
