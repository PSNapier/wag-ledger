<?php

use App\Concerns\HasCurrentLocation;
use App\Models\CompatibilityGroup;
use App\Models\PlaytimeRule;
use App\Models\RoomType;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('Playtime Rules')] class extends Component {
    use HasCurrentLocation;

    public bool $showModal = false;

    public ?int $editingId = null;

    #[Validate('required|exists:room_types,id')]
    public ?int $roomTypeId = null;

    #[Validate('nullable|exists:compatibility_groups,id')]
    public int|string|null $compatibilityGroupId = null;

    #[Validate('required|integer|min:1')]
    public int $sessionsPerDay = 2;

    #[Validate('required|integer|min:1')]
    public int $minutesPerSession = 30;

    public function create(): void
    {
        $this->reset('editingId', 'roomTypeId', 'compatibilityGroupId', 'sessionsPerDay', 'minutesPerSession');
        $this->sessionsPerDay = 2;
        $this->minutesPerSession = 30;
        $this->compatibilityGroupId = '';
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $rule = PlaytimeRule::with(['roomType', 'compatibilityGroup'])->findOrFail($id);
        $this->editingId = $rule->id;
        $this->roomTypeId = $rule->room_type_id;
        $this->compatibilityGroupId = $rule->compatibility_group_id ?? '';
        $this->sessionsPerDay = $rule->sessions_per_day;
        $this->minutesPerSession = $rule->minutes_per_session;
        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate();
        $locationId = $this->currentLocationId();

        if ($locationId === null) {
            return;
        }

        $compatibilityGroupId = $validated['compatibilityGroupId'] === ''
            || $validated['compatibilityGroupId'] === null
            ? null
            : (int) $validated['compatibilityGroupId'];

        $data = [
            'room_type_id' => $validated['roomTypeId'],
            'compatibility_group_id' => $compatibilityGroupId,
            'sessions_per_day' => $validated['sessionsPerDay'],
            'minutes_per_session' => $validated['minutesPerSession'],
        ];

        if ($this->editingId) {
            PlaytimeRule::findOrFail($this->editingId)->update($data);
        } else {
            PlaytimeRule::create($data);
        }

        $this->showModal = false;
        $this->reset('editingId', 'roomTypeId', 'compatibilityGroupId', 'sessionsPerDay', 'minutesPerSession');
    }

    public function delete(int $id): void
    {
        PlaytimeRule::findOrFail($id)->delete();
    }

    public function with(): array
    {
        $locationId = $this->currentLocationId();

        if ($locationId === null) {
            return [
                'playtime_rules' => collect(),
                'roomTypes' => collect(),
                'compatibilityGroups' => collect(),
            ];
        }

        return [
            'playtime_rules' => PlaytimeRule::query()
                ->with(['roomType', 'compatibilityGroup'])
                ->whereHas('roomType', fn ($q) => $q->where('location_id', $locationId))
                ->orderBy('room_type_id')
                ->orderBy('compatibility_group_id')
                ->get(),
            'roomTypes' => RoomType::query()
                ->where('location_id', $locationId)
                ->orderBy('name')
                ->get(),
            'compatibilityGroups' => CompatibilityGroup::query()
                ->where('location_id', $locationId)
                ->orderBy('display_order')
                ->get(),
        ];
    }
}; ?>

<section class="w-full">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <flux:heading size="xl">{{ __('Playtime Rules') }}</flux:heading>
            <flux:subheading>{{ __('Manage playtime limits by room type and compatibility group.') }}</flux:subheading>
        </div>
        <flux:button variant="primary" wire:click="create" icon="plus">
            {{ __('Add Rule') }}
        </flux:button>
    </div>

    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
            <thead class="bg-zinc-50 dark:bg-zinc-800">
                <tr>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Room Type') }}</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Compatibility Group') }}</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Sessions/Day') }}</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Minutes/Session') }}</th>
                    <th class="px-4 py-3 text-right text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($playtime_rules as $rule)
                    <tr wire:key="rule-{{ $rule->id }}">
                        <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $rule->roomType->name }}</td>
                        <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $rule->compatibilityGroup?->name ?? __('All') }}</td>
                        <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $rule->sessions_per_day }}</td>
                        <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $rule->minutes_per_session }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <flux:button variant="ghost" size="sm" wire:click="edit({{ $rule->id }})" icon="pencil" />
                                <flux:button variant="ghost" size="sm" wire:click="delete({{ $rule->id }})" wire:confirm="{{ __('Delete this rule?') }}" icon="trash" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            {{ __('No playtime rules yet. Add your first rule to get started.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <flux:modal wire:model="showModal" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editingId ? __('Edit Playtime Rule') : __('Add Playtime Rule') }}</flux:heading>
                <flux:subheading>{{ __('Configure sessions and minutes per day.') }}</flux:subheading>
            </div>

            <flux:select wire:model="roomTypeId" :label="__('Room Type')" placeholder="{{ __('Select room type') }}" required>
                @foreach ($roomTypes as $roomType)
                    <flux:select.option :value="$roomType->id" wire:key="room-{{ $roomType->id }}">{{ $roomType->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="compatibilityGroupId" :label="__('Compatibility Group')" placeholder="{{ __('All groups') }}">
                <flux:select.option value="">{{ __('All groups') }}</flux:select.option>
                @foreach ($compatibilityGroups as $group)
                    <flux:select.option :value="$group->id" wire:key="group-{{ $group->id }}">{{ $group->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="sessionsPerDay" type="number" min="1" :label="__('Sessions per Day')" required />
            <flux:input wire:model="minutesPerSession" type="number" min="1" :label="__('Minutes per Session')" required />

            <div class="flex justify-end gap-3">
                <flux:button variant="ghost" wire:click="$set('showModal', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="primary" type="submit">{{ $editingId ? __('Update') : __('Create') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
