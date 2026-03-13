<?php

use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

new #[Title('Roles & Permissions')] class extends Component {
    public bool $showModal = false;
    public ?int $editingId = null;

    #[Validate('required|string|max:255')]
    public string $name = '';

    /** @var array<int, string> */
    public array $selectedPermissions = [];

    public function create(): void
    {
        $this->reset('editingId', 'name', 'selectedPermissions');
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $role = Role::findOrFail($id);
        $this->editingId = $role->id;
        $this->name = $role->name;
        $this->selectedPermissions = $role->permissions->pluck('name')->all();
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate();

        if ($this->editingId) {
            $role = Role::findOrFail($this->editingId);
            $role->update(['name' => $this->name]);
        } else {
            $role = Role::create(['name' => $this->name]);
        }

        $role->syncPermissions($this->selectedPermissions);

        $this->showModal = false;
        $this->reset('editingId', 'name', 'selectedPermissions');
    }

    public function deleteRole(int $id): void
    {
        $role = Role::findOrFail($id);

        if ($role->name === 'super-admin') {
            return;
        }

        $role->delete();
    }

    public function with(): array
    {
        return [
            'roles' => Role::with('permissions')->orderBy('name')->get(),
            'permissions' => Permission::orderBy('name')->get(),
        ];
    }
}; ?>

<section class="w-full">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <flux:heading size="xl">{{ __('Roles & Permissions') }}</flux:heading>
            <flux:subheading>{{ __('Manage roles and assign permissions.') }}</flux:subheading>
        </div>
        <flux:button variant="primary" wire:click="create" icon="plus">
            {{ __('Add Role') }}
        </flux:button>
    </div>

    <div class="space-y-4">
        @foreach ($roles as $role)
            <div wire:key="role-{{ $role->id }}" class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex items-center justify-between">
                    <div>
                        <flux:heading size="lg">{{ $role->name }}</flux:heading>
                        <div class="mt-2 flex flex-wrap gap-1">
                            @foreach ($role->permissions as $permission)
                                <flux:badge size="sm" variant="outline">{{ $permission->name }}</flux:badge>
                            @endforeach
                            @if ($role->permissions->isEmpty())
                                <flux:text size="sm" class="italic">{{ __('No permissions assigned') }}</flux:text>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <flux:button variant="ghost" size="sm" wire:click="edit({{ $role->id }})" icon="pencil" />
                        @if ($role->name !== 'super-admin')
                            <flux:button variant="ghost" size="sm" wire:click="deleteRole({{ $role->id }})" wire:confirm="{{ __('Delete this role?') }}" icon="trash" />
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <flux:modal wire:model="showModal" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editingId ? __('Edit Role') : __('Add Role') }}</flux:heading>
            </div>

            <flux:input wire:model="name" :label="__('Role Name')" required />

            <fieldset>
                <flux:heading size="sm" class="mb-3">{{ __('Permissions') }}</flux:heading>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach ($permissions as $permission)
                        <flux:checkbox
                            wire:model="selectedPermissions"
                            :label="$permission->name"
                            :value="$permission->name"
                            wire:key="perm-{{ $permission->id }}"
                        />
                    @endforeach
                </div>
            </fieldset>

            <div class="flex justify-end gap-3">
                <flux:button variant="ghost" wire:click="$set('showModal', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="primary" type="submit">{{ $editingId ? __('Update') : __('Create') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
