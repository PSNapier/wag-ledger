<?php

use App\Models\Location;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('Manage Locations')] class extends Component {
    public bool $showModal = false;
    public ?int $editingId = null;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('nullable|string|max:255')]
    public string $address = '';

    #[Validate('required|string|timezone:all')]
    public string $timezone = 'America/Chicago';

    #[Validate('boolean')]
    public bool $active = true;

    public function create(): void
    {
        $this->reset('editingId', 'name', 'address', 'timezone', 'active');
        $this->timezone = 'America/Chicago';
        $this->active = true;
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $location = Location::findOrFail($id);
        $this->editingId = $location->id;
        $this->name = $location->name;
        $this->address = $location->address ?? '';
        $this->timezone = $location->timezone;
        $this->active = $location->active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate();

        if ($this->editingId) {
            Location::findOrFail($this->editingId)->update($validated);
        } else {
            Location::create($validated);
        }

        $this->showModal = false;
        $this->reset('editingId', 'name', 'address', 'timezone', 'active');
    }

    public function toggleActive(int $id): void
    {
        $location = Location::findOrFail($id);
        $location->update(['active' => ! $location->active]);
    }

    public function with(): array
    {
        return [
            'locations' => Location::query()->orderBy('name')->get(),
        ];
    }
}; ?>

<section class="w-full">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <flux:heading size="xl">{{ __('Locations') }}</flux:heading>
            <flux:subheading>{{ __('Manage kennel locations and their timezones.') }}</flux:subheading>
        </div>
        <flux:button variant="primary" wire:click="create" icon="plus">
            {{ __('Add Location') }}
        </flux:button>
    </div>

    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
            <thead class="bg-zinc-50 dark:bg-zinc-800">
                <tr>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Name') }}</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Address') }}</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Timezone') }}</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Status') }}</th>
                    <th class="px-4 py-3 text-right text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($locations as $location)
                    <tr wire:key="location-{{ $location->id }}">
                        <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $location->name }}</td>
                        <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $location->address ?? '—' }}</td>
                        <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $location->timezone }}</td>
                        <td class="px-4 py-3">
                            <flux:badge :variant="$location->active ? 'pill' : 'outline'" :color="$location->active ? 'green' : 'zinc'" size="sm">
                                {{ $location->active ? __('Active') : __('Inactive') }}
                            </flux:badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <flux:button variant="ghost" size="sm" wire:click="edit({{ $location->id }})" icon="pencil" />
                                <flux:button variant="ghost" size="sm" wire:click="toggleActive({{ $location->id }})" :icon="$location->active ? 'eye-slash' : 'eye'" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            {{ __('No locations yet. Add your first location to get started.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <flux:modal wire:model="showModal" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editingId ? __('Edit Location') : __('Add Location') }}</flux:heading>
                <flux:subheading>{{ __('Configure the location name, address, and timezone.') }}</flux:subheading>
            </div>

            <flux:input wire:model="name" :label="__('Name')" placeholder="Downtown Kennel" required />
            <flux:input wire:model="address" :label="__('Address')" placeholder="123 Main St, Denver, CO" />

            <flux:select wire:model="timezone" :label="__('Timezone')">
                <flux:select.option value="America/New_York">Eastern (America/New_York)</flux:select.option>
                <flux:select.option value="America/Chicago">Central (America/Chicago)</flux:select.option>
                <flux:select.option value="America/Denver">Mountain (America/Denver)</flux:select.option>
                <flux:select.option value="America/Los_Angeles">Pacific (America/Los_Angeles)</flux:select.option>
                <flux:select.option value="America/Anchorage">Alaska (America/Anchorage)</flux:select.option>
                <flux:select.option value="Pacific/Honolulu">Hawaii (Pacific/Honolulu)</flux:select.option>
            </flux:select>

            <flux:switch wire:model="active" :label="__('Active')" />

            <div class="flex justify-end gap-3">
                <flux:button variant="ghost" wire:click="$set('showModal', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="primary" type="submit">{{ $editingId ? __('Update') : __('Create') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
