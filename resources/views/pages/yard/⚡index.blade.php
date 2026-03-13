<?php

use App\Concerns\HasCurrentLocation;
use App\Models\CompatibilityGroup;
use App\Models\DailyRosterEntry;
use App\Models\PlaySession;
use App\Models\Skip;
use App\Models\SkipReason;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Yard')] class extends Component {
    use HasCurrentLocation;

    public ?int $groupId = null;

    public bool $showSkipModal = false;
    public ?int $skipEntryId = null;
    public ?int $skipReasonId = null;
    public string $skipNotes = '';

    public bool $showNotesModal = false;
    public ?int $notesEntryId = null;
    public ?int $notesSessionId = null;
    public string $sessionNotes = '';

    public function mount(?int $groupId = null): void
    {
        $locationId = $this->currentLocationId();
        if (! $locationId) {
            return;
        }

        if ($groupId) {
            $this->groupId = $groupId;
        } else {
            $first = CompatibilityGroup::where('location_id', $locationId)
                ->where('active', true)
                ->orderBy('display_order')
                ->first();
            $this->groupId = $first?->id;
        }
    }

    public function switchGroup(int $groupId): void
    {
        $this->groupId = $groupId;
    }

    public function checkIn(int $entryId): void
    {
        $entry = DailyRosterEntry::findOrFail($entryId);

        if ($entry->hasActiveSession()) {
            return;
        }

        PlaySession::create([
            'roster_entry_id' => $entry->id,
            'compatibility_group_id' => $this->groupId,
            'checked_in_at' => now(),
            'checked_in_by' => auth()->id(),
        ]);
    }

    public function checkOut(int $entryId): void
    {
        $session = PlaySession::where('roster_entry_id', $entryId)
            ->whereNull('checked_out_at')
            ->latest('checked_in_at')
            ->first();

        if (! $session) {
            return;
        }

        $session->update([
            'checked_out_at' => now(),
            'checked_out_by' => auth()->id(),
        ]);
    }

    public function openSkipModal(int $entryId): void
    {
        $this->skipEntryId = $entryId;
        $this->skipReasonId = null;
        $this->skipNotes = '';
        $this->showSkipModal = true;
    }

    public function saveSkip(): void
    {
        $this->validate([
            'skipEntryId' => 'required|exists:daily_roster_entries,id',
            'skipReasonId' => 'required|exists:skip_reasons,id',
        ]);

        Skip::create([
            'roster_entry_id' => $this->skipEntryId,
            'skip_reason_id' => $this->skipReasonId,
            'skipped_by' => auth()->id(),
            'notes' => $this->skipNotes ?: null,
        ]);

        $this->showSkipModal = false;
    }

    public function openNotesModal(int $entryId, ?int $sessionId = null): void
    {
        $this->notesEntryId = $entryId;
        $this->notesSessionId = $sessionId;

        if ($sessionId) {
            $session = PlaySession::find($sessionId);
            $this->sessionNotes = $session?->notes ?? '';
        } else {
            $this->sessionNotes = '';
        }

        $this->showNotesModal = true;
    }

    public function saveNotes(): void
    {
        if ($this->notesSessionId) {
            PlaySession::where('id', $this->notesSessionId)->update([
                'notes' => $this->sessionNotes ?: null,
            ]);
        }

        $this->showNotesModal = false;
    }

    #[On('location-changed')]
    public function onLocationChanged(int $locationId): void
    {
        $first = CompatibilityGroup::where('location_id', $locationId)
            ->where('active', true)
            ->orderBy('display_order')
            ->first();
        $this->groupId = $first?->id;
    }

    public function with(): array
    {
        $locationId = $this->currentLocationId();

        $groups = $locationId
            ? CompatibilityGroup::where('location_id', $locationId)->where('active', true)->orderBy('display_order')->get()
            : collect();

        $entries = collect();
        if ($locationId && $this->groupId) {
            $entries = DailyRosterEntry::query()
                ->where('location_id', $locationId)
                ->whereDate('date', now()->toDateString())
                ->whereHas('compatibilityGroups', fn ($q) => $q->where('compatibility_group_id', $this->groupId))
                ->with(['room.roomType', 'compatibilityGroups', 'addons', 'playSessions.checkedInByUser', 'playSessions.checkedOutByUser', 'skips.skipReason'])
                ->orderBy('dog_name')
                ->get();
        }

        return [
            'groups' => $groups,
            'entries' => $entries,
            'skipReasons' => SkipReason::where('active', true)->orderBy('sort_order')->get(),
        ];
    }
}; ?>

<section class="w-full">
    @if (! $this->currentLocationId())
        <flux:callout variant="warning" icon="exclamation-triangle">
            <flux:callout.heading>{{ __('No location selected') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Select a location from the sidebar to view the yard.') }}</flux:callout.text>
        </flux:callout>
    @else
        {{-- Group tabs --}}
        <div class="mb-4 flex gap-2 overflow-x-auto">
            @foreach ($groups as $group)
                <flux:button
                    wire:click="switchGroup({{ $group->id }})"
                    :variant="$groupId === $group->id ? 'primary' : 'outline'"
                    size="sm"
                    wire:key="tab-{{ $group->id }}"
                >
                    {{ $group->name }}
                </flux:button>
            @endforeach
        </div>

        @if ($entries->isEmpty())
            <div class="py-12 text-center">
                <flux:heading size="lg">{{ __('No dogs in this yard today') }}</flux:heading>
                <flux:subheading>{{ __('Add dogs to the roster and assign them to this compatibility group.') }}</flux:subheading>
            </div>
        @else
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($entries as $entry)
                    @php
                        $isOut = $entry->hasActiveSession();
                        $totalMinutes = $entry->totalPlaytimeMinutes();
                        $requiredMinutes = $entry->requiredPlaytimeMinutes();
                        $hasSkip = $entry->skips->isNotEmpty();
                        $playtimeMet = $requiredMinutes > 0 && $totalMinutes >= $requiredMinutes;
                        $statusColor = match(true) {
                            $hasSkip => 'border-amber-400 dark:border-amber-600',
                            $playtimeMet => 'border-green-400 dark:border-green-600',
                            $isOut => 'border-blue-400 dark:border-blue-600',
                            $totalMinutes > 0 => 'border-yellow-400 dark:border-yellow-600',
                            default => 'border-red-400 dark:border-red-600',
                        };
                    @endphp
                    <div wire:key="entry-{{ $entry->id }}" class="rounded-xl border-2 p-4 {{ $statusColor }} bg-white dark:bg-zinc-800">
                        <div class="flex items-start justify-between">
                            <div>
                                <flux:heading size="lg">{{ $entry->dog_name }}</flux:heading>
                                <flux:text size="sm">
                                    {{ $entry->lodging_number ?? '—' }}
                                    @if ($entry->room?->roomType)
                                        &middot; {{ $entry->room->roomType->name }}
                                    @endif
                                </flux:text>
                                @if ($entry->owner_name)
                                    <flux:text size="sm" class="text-zinc-400">{{ $entry->owner_name }}</flux:text>
                                @endif
                            </div>
                            <div class="text-right">
                                <div class="text-lg font-bold {{ $playtimeMet ? 'text-green-600 dark:text-green-400' : ($totalMinutes > 0 ? 'text-yellow-600 dark:text-yellow-400' : 'text-zinc-400') }}">
                                    {{ $totalMinutes }}m
                                </div>
                                @if ($requiredMinutes > 0)
                                    <flux:text size="xs">/ {{ $requiredMinutes }}m</flux:text>
                                @endif
                            </div>
                        </div>

                        {{-- Playtime progress bar --}}
                        @if ($requiredMinutes > 0)
                            <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                                <div class="h-full rounded-full {{ $playtimeMet ? 'bg-green-500' : 'bg-yellow-500' }}" style="width: {{ min(100, ($totalMinutes / $requiredMinutes) * 100) }}%"></div>
                            </div>
                        @endif

                        {{-- Skip badges --}}
                        @foreach ($entry->skips as $skip)
                            <div wire:key="skip-{{ $skip->id }}" class="mt-2">
                                <flux:badge size="sm" color="amber">{{ $skip->skipReason->name }}</flux:badge>
                                @if ($skip->notes)
                                    <flux:text size="xs" class="mt-1 italic">{{ $skip->notes }}</flux:text>
                                @endif
                            </div>
                        @endforeach

                        {{-- Actions --}}
                        <div class="mt-3 flex flex-wrap gap-2">
                            @if ($isOut)
                                <flux:button wire:click="checkOut({{ $entry->id }})" variant="primary" size="sm" class="flex-1">
                                    {{ __('Check Out') }}
                                </flux:button>
                            @else
                                <flux:button wire:click="checkIn({{ $entry->id }})" variant="filled" size="sm" class="flex-1">
                                    {{ __('Check In') }}
                                </flux:button>
                            @endif
                            <flux:button wire:click="openSkipModal({{ $entry->id }})" variant="ghost" size="sm" icon="x-mark" />
                            <flux:button wire:click="openNotesModal({{ $entry->id }})" variant="ghost" size="sm" icon="chat-bubble-left" />
                        </div>

                        {{-- Session history --}}
                        @if ($entry->playSessions->isNotEmpty())
                            <div class="mt-3 space-y-1 border-t border-zinc-200 pt-2 dark:border-zinc-700">
                                @foreach ($entry->playSessions->sortByDesc('checked_in_at') as $session)
                                    <div wire:key="session-{{ $session->id }}" class="flex items-center justify-between text-xs text-zinc-500 dark:text-zinc-400">
                                        <span>
                                            {{ $session->checked_in_at->setTimezone($this->currentLocation()?->timezone ?? 'UTC')->format('g:i A') }}
                                            @if ($session->checked_out_at)
                                                — {{ $session->checked_out_at->setTimezone($this->currentLocation()?->timezone ?? 'UTC')->format('g:i A') }}
                                                ({{ $session->durationMinutes() }}m)
                                            @else
                                                — <span class="font-medium text-blue-500">{{ __('Out now') }}</span>
                                            @endif
                                        </span>
                                        @if ($session->notes)
                                            <flux:tooltip :content="$session->notes">
                                                <flux:icon.chat-bubble-left class="size-3" />
                                            </flux:tooltip>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Notes --}}
                        @if ($entry->notes)
                            <flux:text size="xs" class="mt-2 italic text-zinc-400">{{ $entry->notes }}</flux:text>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    @endif

    {{-- Skip Modal --}}
    <flux:modal wire:model="showSkipModal" class="w-full max-w-sm">
        <form wire:submit="saveSkip" class="space-y-4">
            <flux:heading size="lg">{{ __('Skip Dog') }}</flux:heading>

            <flux:select wire:model="skipReasonId" :label="__('Reason')" required>
                <flux:select.option value="">{{ __('Select reason...') }}</flux:select.option>
                @foreach ($skipReasons as $reason)
                    <flux:select.option :value="$reason->id" wire:key="reason-{{ $reason->id }}">{{ $reason->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:textarea wire:model="skipNotes" :label="__('Notes (optional)')" rows="2" />

            <div class="flex justify-end gap-3">
                <flux:button variant="ghost" wire:click="$set('showSkipModal', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="primary" type="submit">{{ __('Skip') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Notes Modal --}}
    <flux:modal wire:model="showNotesModal" class="w-full max-w-sm">
        <form wire:submit="saveNotes" class="space-y-4">
            <flux:heading size="lg">{{ __('Session Notes') }}</flux:heading>

            <flux:textarea wire:model="sessionNotes" :label="__('Notes')" rows="3" />

            <div class="flex justify-end gap-3">
                <flux:button variant="ghost" wire:click="$set('showNotesModal', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
