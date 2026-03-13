<?php

use App\Concerns\HasCurrentLocation;
use App\Models\CompatibilityGroup;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('Compatibility Groups')] class extends Component {
    use HasCurrentLocation;

    public bool $showModal = false;

    public ?int $editingId = null;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('integer')]
    public int $displayOrder = 0;

    #[Validate('boolean')]
    public bool $active = true;

    public function create(): void
    {
        $this->reset('editingId', 'name', 'displayOrder', 'active');
        $this->displayOrder = 0;
        $this->active = true;
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $group = CompatibilityGroup::findOrFail($id);
        $this->editingId = $group->id;
        $this->name = $group->name;
        $this->displayOrder = $group->display_order;
        $this->active = $group->active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate();
        $locationId = $this->currentLocationId();

        if ($locationId === null) {
            return;
        }

        $data = [
            'name' => $validated['name'],
            'display_order' => $validated['displayOrder'],
            'active' => $validated['active'],
            'location_id' => $locationId,
        ];

        if ($this->editingId) {
            CompatibilityGroup::findOrFail($this->editingId)->update($data);
        } else {
            CompatibilityGroup::create($data);
        }

        $this->showModal = false;
        $this->reset('editingId', 'name', 'displayOrder', 'active');
    }

    public function toggleActive(int $id): void
    {
        $group = CompatibilityGroup::findOrFail($id);
        $group->update(['active' => ! $group->active]);
    }

    public function with(): array
    {
        $locationId = $this->currentLocationId();

        return [
            'compatibility_groups' => $locationId
                ? CompatibilityGroup::query()
                    ->where('location_id', $locationId)
                    ->orderBy('display_order')
                    ->get()
                : collect(),
        ];
    }
}; ?>

<section class="w-full">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <flux:heading size="xl">{{ __('Compatibility Groups') }}</flux:heading>
            <flux:subheading>{{ __('Manage compatibility groups for this location.') }}</flux:subheading>
        </div>
        <flux:button variant="primary" wire:click="create" icon="plus">
            {{ __('Add Group') }}
        </flux:button>
    </div>

    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
            <thead class="bg-zinc-50 dark:bg-zinc-800">
                <tr>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Name') }}</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Display Order') }}</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Status') }}</th>
                    <th class="px-4 py-3 text-right text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($compatibility_groups as $group)
                    <tr wire:key="group-{{ $group->id }}">
                        <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $group->name }}</td>
                        <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $group->display_order }}</td>
                        <td class="px-4 py-3">
                            <flux:badge :variant="$group->active ? 'pill' : 'outline'" :color="$group->active ? 'green' : 'zinc'" size="sm">
                                {{ $group->active ? __('Active') : __('Inactive') }}
                            </flux:badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <flux:button variant="ghost" size="sm" wire:click="edit({{ $group->id }})" icon="pencil" />
                                <flux:button variant="ghost" size="sm" wire:click="toggleActive({{ $group->id }})" :icon="$group->active ? 'eye-slash' : 'eye'" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            {{ __('No compatibility groups yet. Add your first group to get started.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <flux:modal wire:model="showModal" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editingId ? __('Edit Compatibility Group') : __('Add Compatibility Group') }}</flux:heading>
                <flux:subheading>{{ __('Configure the group name and display order.') }}</flux:subheading>
            </div>

            <flux:input wire:model="name" :label="__('Name')" placeholder="Small dogs" required />
            <flux:input wire:model="displayOrder" type="number" :label="__('Display Order')" />

            <flux:switch wire:model="active" :label="__('Active')" />

            <div class="flex justify-end gap-3">
                <flux:button variant="ghost" wire:click="$set('showModal', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="primary" type="submit">{{ $editingId ? __('Update') : __('Create') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
