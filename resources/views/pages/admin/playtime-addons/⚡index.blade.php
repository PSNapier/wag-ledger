<?php

use App\Models\PlaytimeAddon;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('Playtime Addons')] class extends Component {
    public bool $showModal = false;
    public ?int $editingId = null;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|integer|min:1')]
    public int $additionalMinutes = 15;

    #[Validate('boolean')]
    public bool $active = true;

    #[Validate('integer')]
    public int $sortOrder = 0;

    public function create(): void
    {
        $this->reset('editingId', 'name', 'additionalMinutes', 'active', 'sortOrder');
        $this->additionalMinutes = 15;
        $this->active = true;
        $this->sortOrder = 0;
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $addon = PlaytimeAddon::findOrFail($id);
        $this->editingId = $addon->id;
        $this->name = $addon->name;
        $this->additionalMinutes = $addon->additional_minutes;
        $this->active = $addon->active;
        $this->sortOrder = $addon->sort_order;
        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate();

        $data = [
            'name' => $validated['name'],
            'additional_minutes' => $validated['additionalMinutes'],
            'active' => $validated['active'],
            'sort_order' => $validated['sortOrder'],
        ];

        if ($this->editingId) {
            PlaytimeAddon::findOrFail($this->editingId)->update($data);
        } else {
            PlaytimeAddon::create($data);
        }

        $this->showModal = false;
        $this->reset('editingId', 'name', 'additionalMinutes', 'active', 'sortOrder');
    }

    public function toggleActive(int $id): void
    {
        $addon = PlaytimeAddon::findOrFail($id);
        $addon->update(['active' => ! $addon->active]);
    }

    public function with(): array
    {
        return [
            'playtimeAddons' => PlaytimeAddon::query()->orderBy('sort_order')->get(),
        ];
    }
}; ?>

<section class="w-full">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <flux:heading size="xl">{{ __('Playtime Addons') }}</flux:heading>
            <flux:subheading>{{ __('Manage global playtime addons with per-location overrides.') }}</flux:subheading>
        </div>
        <flux:button variant="primary" wire:click="create" icon="plus">
            {{ __('Add Playtime Addon') }}
        </flux:button>
    </div>

    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
            <thead class="bg-zinc-50 dark:bg-zinc-800">
                <tr>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Name') }}</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Minutes') }}</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Sort Order') }}</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Status') }}</th>
                    <th class="px-4 py-3 text-right text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($playtimeAddons as $addon)
                    <tr wire:key="playtime-addon-{{ $addon->id }}">
                        <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $addon->name }}</td>
                        <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $addon->additional_minutes }}</td>
                        <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $addon->sort_order }}</td>
                        <td class="px-4 py-3">
                            <flux:badge :variant="$addon->active ? 'pill' : 'outline'" :color="$addon->active ? 'green' : 'zinc'" size="sm">
                                {{ $addon->active ? __('Active') : __('Inactive') }}
                            </flux:badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <flux:button variant="ghost" size="sm" wire:click="edit({{ $addon->id }})" icon="pencil" />
                                <flux:button variant="ghost" size="sm" wire:click="toggleActive({{ $addon->id }})" :icon="$addon->active ? 'eye-slash' : 'eye'" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            {{ __('No playtime addons yet. Add your first addon to get started.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <flux:modal wire:model="showModal" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editingId ? __('Edit Playtime Addon') : __('Add Playtime Addon') }}</flux:heading>
                <flux:subheading>{{ __('Configure the addon name and additional minutes.') }}</flux:subheading>
            </div>

            <flux:input wire:model="name" :label="__('Name')" placeholder="Extra 15 min" required />
            <flux:input wire:model="additionalMinutes" :label="__('Additional Minutes')" type="number" min="1" required />
            <flux:input wire:model="sortOrder" :label="__('Sort Order')" type="number" min="0" />
            <flux:switch wire:model="active" :label="__('Active')" />

            <div class="flex justify-end gap-3">
                <flux:button variant="ghost" wire:click="$set('showModal', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="primary" type="submit">{{ $editingId ? __('Update') : __('Create') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
