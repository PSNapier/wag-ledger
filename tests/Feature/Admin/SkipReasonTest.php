<?php

use App\Models\SkipReason;
use App\Models\User;
use Livewire\Livewire;

test('skip reasons page requires authentication', function () {
    $this->get(route('admin.skip-reasons'))->assertRedirect(route('login'));
});

test('skip reasons page can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.skip-reasons'))->assertOk();
});

test('can create a skip reason', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::admin.skip-reasons.index')
        ->call('create')
        ->set('name', 'Owner requested')
        ->set('sortOrder', 1)
        ->call('save');

    $this->assertDatabaseHas('skip_reasons', [
        'name' => 'Owner requested',
        'sort_order' => 1,
        'active' => true,
    ]);
});

test('can edit a skip reason', function () {
    $user = User::factory()->create();
    $reason = SkipReason::factory()->create(['name' => 'Old Name']);

    Livewire::actingAs($user)
        ->test('pages::admin.skip-reasons.index')
        ->call('edit', $reason->id)
        ->set('name', 'New Name')
        ->call('save');

    $this->assertDatabaseHas('skip_reasons', [
        'id' => $reason->id,
        'name' => 'New Name',
    ]);
});

test('can toggle skip reason active status', function () {
    $user = User::factory()->create();
    $reason = SkipReason::factory()->create(['active' => true]);

    Livewire::actingAs($user)
        ->test('pages::admin.skip-reasons.index')
        ->call('toggleActive', $reason->id);

    expect($reason->fresh()->active)->toBeFalse();
});

test('name is required when creating a skip reason', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::admin.skip-reasons.index')
        ->call('create')
        ->set('name', '')
        ->call('save')
        ->assertHasErrors(['name' => 'required']);
});
