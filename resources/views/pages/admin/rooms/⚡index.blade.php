<?php

use App\Concerns\HasCurrentLocation;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('Rooms')] class extends Component {
    use HasCurrentLocation;

    public bool $showModal = false;
    public ?int $editingId = null;

    #[Validate('required|string|max:50')]
    public string $number = '';

    public ?int $roomTypeId = null;

    #[Validate('boolean')]
    public bool $active = true;

    public function create(): void
    {
        $this->reset('editingId', 'number', 'roomTypeId', 'active');
        $this->active = true;
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $room = Room::where('location_id', $this->currentLocationId())->with('roomType')->findOrFail($id);
        $this->editingId = $room->id;
        $this->number = $room->number;
        $this->roomTypeId = $room->room_type_id;
        $this->active = $room->active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $locationId = $this->currentLocationId();
        if (! $locationId) {
            return;
        }

        $this->validate([
            'number' => 'required|string|max:50',
            'roomTypeId' => ['required', Rule::exists('room_types', 'id')->where('location_id', $locationId)],
            'active' => 'boolean',
        ]);

        $validated = [
            'number' => $this->number,
            'room_type_id' => $this->roomTypeId,
            'active' => $this->active,
        ];

        if ($this->editingId) {
            Room::where('location_id', $locationId)->findOrFail($this->editingId)->update($validated);
        } else {
            Room::create([...$validated, 'location_id' => $locationId]);
        }

        $this->showModal = false;
        $this->reset('editingId', 'number', 'roomTypeId', 'active');
    }

    public function toggleActive(int $id): void
    {
        $room = Room::where('location_id', $this->currentLocationId())->findOrFail($id);
        $room->update(['active' => ! $room->active]);
    }

    public function with(): array
    {
        $locationId = $this->currentLocationId();

        return [
            'rooms' => $locationId
                ? Room::query()->where('location_id', $locationId)->with('roomType')->orderBy('number')->get()
                : collect(),
            'roomTypes' => $locationId
                ? RoomType::query()->where('location_id', $locationId)->orderBy('name')->get()
                : collect(),
        ];
    }
}; ?>

<section class="w-full">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <flux:heading size="xl">{{ __('Rooms') }}</flux:heading>
            <flux:subheading>{{ __('Manage rooms for the current location.') }}</flux:subheading>
        </div>
        @if ($this->currentLocationId())
            <flux:button variant="primary" wire:click="create" icon="plus">
                {{ __('Add Room') }}
            </flux:button>
        @endif
    </div>

    @if (! $this->currentLocationId())
        <flux:callout variant="warning" icon="exclamation-triangle">
            {{ __('Please select a location from the switcher above to manage rooms.') }}
        </flux:callout>
    @else
        <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-800">
                    <tr>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Number') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Room Type') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Status') }}</th>
                        <th class="px-4 py-3 text-right text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($rooms as $room)
                        <tr wire:key="room-{{ $room->id }}">
                            <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $room->number }}</td>
                            <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $room->roomType?->name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <flux:badge :variant="$room->active ? 'pill' : 'outline'" :color="$room->active ? 'green' : 'zinc'" size="sm">
                                    {{ $room->active ? __('Active') : __('Inactive') }}
                                </flux:badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <flux:button variant="ghost" size="sm" wire:click="edit({{ $room->id }})" icon="pencil" />
                                    <flux:button variant="ghost" size="sm" wire:click="toggleActive({{ $room->id }})" :icon="$room->active ? 'eye-slash' : 'eye'" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                {{ __('No rooms yet. Add your first room to get started.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <flux:modal wire:model="showModal" class="w-full max-w-lg">
            <form wire:submit="save" class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ $editingId ? __('Edit Room') : __('Add Room') }}</flux:heading>
                    <flux:subheading>{{ __('Configure the room number, type, and status.') }}</flux:subheading>
                </div>

                <flux:input wire:model="number" :label="__('Number')" placeholder="101" required />
                <flux:select wire:model="roomTypeId" :label="__('Room Type')" required>
                    <flux:select.option :value="null">{{ __('Select room type') }}</flux:select.option>
                    @foreach ($roomTypes as $rt)
                        <flux:select.option :value="$rt->id" wire:key="room-type-opt-{{ $rt->id }}">{{ $rt->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:switch wire:model="active" :label="__('Active')" />

                <div class="flex justify-end gap-3">
                    <flux:button variant="ghost" wire:click="$set('showModal', false)">{{ __('Cancel') }}</flux:button>
                    <flux:button variant="primary" type="submit">{{ $editingId ? __('Update') : __('Create') }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</section>
