<?php

use App\Concerns\HasCurrentLocation;
use App\Models\RoomType;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('Room Types')] class extends Component {
    use HasCurrentLocation;

    public bool $showModal = false;
    public ?int $editingId = null;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('boolean')]
    public bool $active = true;

    public function create(): void
    {
        $this->reset('editingId', 'name', 'active');
        $this->active = true;
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $roomType = RoomType::where('location_id', $this->currentLocationId())->findOrFail($id);
        $this->editingId = $roomType->id;
        $this->name = $roomType->name;
        $this->active = $roomType->active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $locationId = $this->currentLocationId();
        if (! $locationId) {
            return;
        }

        $validated = $this->validate();

        if ($this->editingId) {
            RoomType::where('location_id', $locationId)->findOrFail($this->editingId)->update($validated);
        } else {
            RoomType::create([...$validated, 'location_id' => $locationId]);
        }

        $this->showModal = false;
        $this->reset('editingId', 'name', 'active');
    }

    public function toggleActive(int $id): void
    {
        $roomType = RoomType::where('location_id', $this->currentLocationId())->findOrFail($id);
        $roomType->update(['active' => ! $roomType->active]);
    }

    public function with(): array
    {
        $locationId = $this->currentLocationId();

        return [
            'room_types' => $locationId
                ? RoomType::query()->where('location_id', $locationId)->orderBy('name')->get()
                : collect(),
        ];
    }
}; ?>

<section class="w-full">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <flux:heading size="xl">{{ __('Room Types') }}</flux:heading>
            <flux:subheading>{{ __('Manage room types for the current location.') }}</flux:subheading>
        </div>
        @if ($this->currentLocationId())
            <flux:button variant="primary" wire:click="create" icon="plus">
                {{ __('Add Room Type') }}
            </flux:button>
        @endif
    </div>

    @if (! $this->currentLocationId())
        <flux:callout variant="warning" icon="exclamation-triangle">
            {{ __('Please select a location from the switcher above to manage room types.') }}
        </flux:callout>
    @else
        <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-800">
                    <tr>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Name') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Status') }}</th>
                        <th class="px-4 py-3 text-right text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($room_types as $roomType)
                        <tr wire:key="room-type-{{ $roomType->id }}">
                            <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $roomType->name }}</td>
                            <td class="px-4 py-3">
                                <flux:badge :variant="$roomType->active ? 'pill' : 'outline'" :color="$roomType->active ? 'green' : 'zinc'" size="sm">
                                    {{ $roomType->active ? __('Active') : __('Inactive') }}
                                </flux:badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <flux:button variant="ghost" size="sm" wire:click="edit({{ $roomType->id }})" icon="pencil" />
                                    <flux:button variant="ghost" size="sm" wire:click="toggleActive({{ $roomType->id }})" :icon="$roomType->active ? 'eye-slash' : 'eye'" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                {{ __('No room types yet. Add your first room type to get started.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <flux:modal wire:model="showModal" class="w-full max-w-lg">
            <form wire:submit="save" class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ $editingId ? __('Edit Room Type') : __('Add Room Type') }}</flux:heading>
                    <flux:subheading>{{ __('Configure the room type name and status.') }}</flux:subheading>
                </div>

                <flux:input wire:model="name" :label="__('Name')" placeholder="Standard" required />
                <flux:switch wire:model="active" :label="__('Active')" />

                <div class="flex justify-end gap-3">
                    <flux:button variant="ghost" wire:click="$set('showModal', false)">{{ __('Cancel') }}</flux:button>
                    <flux:button variant="primary" type="submit">{{ $editingId ? __('Update') : __('Create') }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</section>
