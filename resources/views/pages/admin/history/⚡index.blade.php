<?php

use App\Concerns\HasCurrentLocation;
use App\Models\DailyRosterEntry;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('History & Reports')] class extends Component {
    use HasCurrentLocation;

    public string $date = '';

    public string $search = '';

    public bool $showDogModal = false;

    public ?int $selectedEntryId = null;

    public function mount(): void
    {
        $this->date = Carbon::today()->format('Y-m-d');
    }

    public function viewDog(int $entryId): void
    {
        $this->selectedEntryId = $entryId;
        $this->showDogModal = true;
    }

    public function updatedShowDogModal(): void
    {
        if (! $this->showDogModal) {
            $this->selectedEntryId = null;
        }
    }

    public function exportCsv(): StreamedResponse
    {
        $locationId = $this->currentLocationId();
        $entries = $locationId
            ? DailyRosterEntry::query()
                ->where('location_id', $locationId)
                ->whereDate('date', $this->date)
                ->with(['room.roomType', 'compatibilityGroups', 'addons', 'playSessions', 'skips.skipReason'])
                ->when($this->search !== '', fn ($q) => $q->where('dog_name', 'like', '%'.$this->search.'%'))
                ->orderBy('dog_name')
                ->get()
            : collect();

        $filename = 'history-'.$this->date.'.csv';

        return new StreamedResponse(function () use ($entries): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Dog Name',
                'Owner',
                'Lodging #',
                'Room Type',
                'Total Playtime (min)',
                'Required (min)',
                'Status',
                'Skip Reasons',
                'Sessions',
                'Notes',
            ]);

            foreach ($entries as $entry) {
                $totalMinutes = $entry->totalPlaytimeMinutes();
                $requiredMinutes = $entry->requiredPlaytimeMinutes();
                $hasSkip = $entry->skips->isNotEmpty();
                $status = $hasSkip ? 'Skipped' : ($requiredMinutes > 0 && $totalMinutes >= $requiredMinutes ? 'Met' : 'Missed');
                $skipReasons = $entry->skips->map(fn ($s) => $s->skipReason?->name)->filter()->implode('; ');

                fputcsv($out, [
                    $entry->dog_name,
                    $entry->owner_name ?? '',
                    $entry->lodging_number ?? '',
                    $entry->room?->roomType?->name ?? '',
                    (string) $totalMinutes,
                    (string) $requiredMinutes,
                    $status,
                    $skipReasons,
                    (string) $entry->playSessions->count(),
                    $entry->notes ?? '',
                ]);
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function with(): array
    {
        $locationId = $this->currentLocationId();

        $entries = $locationId
            ? DailyRosterEntry::query()
                ->where('location_id', $locationId)
                ->whereDate('date', $this->date)
                ->with(['room.roomType', 'compatibilityGroups', 'addons', 'playSessions', 'skips.skipReason'])
                ->when($this->search !== '', fn ($q) => $q->where('dog_name', 'like', '%'.$this->search.'%'))
                ->orderBy('dog_name')
                ->get()
            : collect();

        $selectedEntry = null;
        if ($this->selectedEntryId) {
            $selectedEntry = DailyRosterEntry::query()
                ->where('location_id', $locationId)
                ->with([
                    'room.roomType',
                    'playSessions.checkedInByUser',
                    'playSessions.checkedOutByUser',
                    'skips.skipReason',
                    'skips.skippedByUser',
                ])
                ->find($this->selectedEntryId);
        }

        return [
            'entries' => $entries,
            'selectedEntry' => $selectedEntry,
        ];
    }
}; ?>

<section class="w-full">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl">{{ __('History & Reports') }}</flux:heading>
    </div>

    @if (! $this->currentLocationId())
        <flux:callout variant="warning" icon="exclamation-triangle">
            {{ __('Please select a location from the switcher above to view history.') }}
        </flux:callout>
    @else
        <div class="mb-6 flex flex-wrap items-center gap-4">
            <flux:input type="date" wire:model.live="date" />
            <flux:input wire:model.live.debounce.300ms="search" placeholder="{{ __('Search by dog name...') }}" />
            <flux:button variant="outline" wire:click="exportCsv" icon="arrow-down-tray">
                {{ __('Export CSV') }}
            </flux:button>
        </div>

        <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-800">
                    <tr>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Dog Name') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Owner') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Lodging #') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Room Type') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Playtime (actual/required)') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Status') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('# Sessions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($entries as $entry)
                        @php
                            $totalMinutes = $entry->totalPlaytimeMinutes();
                            $requiredMinutes = $entry->requiredPlaytimeMinutes();
                            $hasSkip = $entry->skips->isNotEmpty();
                            $status = $hasSkip ? 'Skipped' : ($requiredMinutes > 0 && $totalMinutes >= $requiredMinutes ? 'Met' : 'Missed');
                            $statusVariant = match ($status) {
                                'Met' => 'green',
                                'Missed' => 'red',
                                'Skipped' => 'amber',
                                default => 'zinc',
                            };
                        @endphp
                        <tr
                            wire:key="entry-{{ $entry->id }}"
                            class="cursor-pointer hover:bg-zinc-50 dark:hover:bg-zinc-800"
                            wire:click="viewDog({{ $entry->id }})"
                        >
                            <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $entry->dog_name }}</td>
                            <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $entry->owner_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $entry->lodging_number ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $entry->room?->roomType?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">
                                {{ $totalMinutes }}/{{ $requiredMinutes }} {{ __('min') }}
                            </td>
                            <td class="px-4 py-3">
                                <flux:badge variant="pill" :color="$statusVariant" size="sm" wire:key="badge-{{ $entry->id }}">
                                    {{ __($status) }}
                                </flux:badge>
                            </td>
                            <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $entry->playSessions->count() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                {{ __('No entries for this date.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Dog Detail Modal --}}
        <flux:modal wire:model="showDogModal" class="w-full max-w-2xl">
            <div class="space-y-6">
                @if ($selectedEntry)
                    <div>
                        <flux:heading size="lg">{{ $selectedEntry->dog_name }}</flux:heading>
                        <flux:subheading>
                            {{ $selectedEntry->owner_name ?? '—' }}
                            @if ($selectedEntry->lodging_number)
                                · {{ __('Lodging') }} #{{ $selectedEntry->lodging_number }}
                            @endif
                        </flux:subheading>
                    </div>

                    @php $tz = $this->currentLocation()?->timezone ?? 'UTC'; @endphp

                    {{-- Sessions --}}
                    <div>
                        <flux:heading size="sm" class="mb-2">{{ __('Play Sessions') }}</flux:heading>
                        @if ($selectedEntry->playSessions->isNotEmpty())
                            <div class="space-y-3">
                                @foreach ($selectedEntry->playSessions->sortByDesc('checked_in_at') as $session)
                                    <div wire:key="modal-session-{{ $session->id }}" class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                                            <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                                {{ $session->checked_in_at->setTimezone($tz)->format('g:i A') }}
                                                —
                                                @if ($session->checked_out_at)
                                                    {{ $session->checked_out_at->setTimezone($tz)->format('g:i A') }}
                                                    ({{ $session->durationMinutes() }} {{ __('min') }})
                                                @else
                                                    {{ __('Out now') }}
                                                @endif
                                            </span>
                                        </div>
                                        <div class="mt-1 space-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                                            @if ($session->checkedInByUser)
                                                <span>{{ __('Checked in by') }}: {{ $session->checkedInByUser->name }}</span>
                                            @endif
                                            @if ($session->checked_out_at && $session->checkedOutByUser)
                                                <span>{{ __('Checked out by') }}: {{ $session->checkedOutByUser->name }}</span>
                                            @endif
                                            @if ($session->notes)
                                                <div class="mt-1 italic">{{ $session->notes }}</div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <flux:text class="text-zinc-500 dark:text-zinc-400">{{ __('No play sessions.') }}</flux:text>
                        @endif
                    </div>

                    {{-- Skips --}}
                    <div>
                        <flux:heading size="sm" class="mb-2">{{ __('Skips') }}</flux:heading>
                        @if ($selectedEntry->skips->isNotEmpty())
                            <div class="space-y-3">
                                @foreach ($selectedEntry->skips as $skip)
                                    <div wire:key="modal-skip-{{ $skip->id }}" class="rounded-lg border border-amber-200 p-3 dark:border-amber-800">
                                        <div class="flex items-center gap-2">
                                            <flux:badge color="amber" size="sm">{{ $skip->skipReason?->name ?? '—' }}</flux:badge>
                                            @if ($skip->skippedByUser)
                                                <flux:text size="xs" class="text-zinc-500 dark:text-zinc-400">
                                                    {{ __('by') }} {{ $skip->skippedByUser->name }}
                                                </flux:text>
                                            @endif
                                        </div>
                                        @if ($skip->notes)
                                            <flux:text size="sm" class="mt-1 italic text-zinc-600 dark:text-zinc-400">{{ $skip->notes }}</flux:text>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <flux:text class="text-zinc-500 dark:text-zinc-400">{{ __('No skips.') }}</flux:text>
                        @endif
                    </div>
                @endif
            </div>
        </flux:modal>
    @endif
</section>
