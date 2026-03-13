<?php

use App\Concerns\HasCurrentLocation;
use App\Models\CompatibilityGroup;
use App\Models\CsvImport;
use App\Models\CsvRow;
use App\Models\DailyRosterEntry;
use App\Models\PlaytimeAddon;
use App\Models\Room;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('Daily Roster')] class extends Component {
    use HasCurrentLocation;

    public string $date;

    public bool $showAddModal = false;

    #[Validate('required|string|max:255')]
    public string $dogName = '';

    public ?string $ownerName = null;

    public ?string $lodgingNumber = null;

    public ?int $roomId = null;

    public ?string $notes = null;

    /** @var array<int> */
    public array $selectedCompatibilityGroups = [];

    /** @var array<int> */
    public array $selectedAddons = [];

    public bool $showImportModal = false;

    public ?int $availableImportId = null;

    public string $importSearch = '';

    /** @var array<int> */
    public array $selectedImportRows = [];

    public function mount(): void
    {
        $this->date = Carbon::today()->format('Y-m-d');
    }

    public function addManual(): void
    {
        $this->resetValidation();
        $this->reset('dogName', 'ownerName', 'lodgingNumber', 'roomId', 'notes', 'selectedCompatibilityGroups', 'selectedAddons');
        $this->showAddModal = true;
    }

    public function saveManual(): void
    {
        $locationId = $this->currentLocationId();
        if (! $locationId) {
            return;
        }

        $this->validate([
            'dogName' => 'required|string|max:255',
            'ownerName' => 'nullable|string|max:255',
            'lodgingNumber' => 'nullable|string|max:50',
            'roomId' => 'nullable|integer|exists:rooms,id',
            'notes' => 'nullable|string|max:1000',
            'selectedCompatibilityGroups' => 'array',
            'selectedCompatibilityGroups.*' => 'integer|exists:compatibility_groups,id',
            'selectedAddons' => 'array',
            'selectedAddons.*' => 'integer|exists:playtime_addons,id',
        ]);

        $entry = DailyRosterEntry::create([
            'location_id' => $locationId,
            'date' => $this->date,
            'dog_name' => $this->dogName,
            'owner_name' => $this->ownerName,
            'lodging_number' => $this->lodgingNumber,
            'room_id' => $this->roomId,
            'notes' => $this->notes,
        ]);

        $entry->compatibilityGroups()->sync($this->selectedCompatibilityGroups);
        $entry->addons()->sync($this->selectedAddons);

        $this->showAddModal = false;
        $this->reset('dogName', 'ownerName', 'lodgingNumber', 'roomId', 'notes', 'selectedCompatibilityGroups', 'selectedAddons');
    }

    public function openImportModal(): void
    {
        $this->reset('availableImportId', 'importSearch', 'selectedImportRows');
        $this->showImportModal = true;
    }

    public function importFromCsv(): void
    {
        $locationId = $this->currentLocationId();
        if (! $locationId || ! $this->availableImportId) {
            return;
        }

        $rows = CsvRow::query()
            ->where('csv_import_id', $this->availableImportId)
            ->when($this->importSearch !== '', function ($q) {
                $term = '%'.$this->importSearch.'%';
                $q->where(function ($q) use ($term) {
                    $q->where('dog_name', 'like', $term)
                        ->orWhere('owner_name', 'like', $term)
                        ->orWhere('lodging_number', 'like', $term)
                        ->orWhere('compatibility_text', 'like', $term);
                });
            })
            ->when(count($this->selectedImportRows) > 0, fn ($q) => $q->whereIn('id', $this->selectedImportRows))
            ->get();

        $rooms = Room::where('location_id', $locationId)->get()->keyBy('number');
        $compatibilityGroups = CompatibilityGroup::where('location_id', $locationId)->get()->keyBy(fn ($g) => strtolower($g->name));

        foreach ($rows as $row) {
            $roomId = null;
            if ($row->lodging_number) {
                $room = $rooms->get($row->lodging_number);
                $roomId = $room?->id;
            }

            $groupIds = [];
            if ($row->compatibility_text) {
                $textParts = array_map('trim', explode(',', $row->compatibility_text));
                foreach ($textParts as $part) {
                    $group = $compatibilityGroups->get(strtolower($part));
                    if ($group) {
                        $groupIds[] = $group->id;
                    }
                }
            }

            $entry = DailyRosterEntry::create([
                'location_id' => $locationId,
                'date' => $this->date,
                'dog_name' => $row->dog_name,
                'owner_name' => $row->owner_name,
                'lodging_number' => $row->lodging_number,
                'room_id' => $roomId,
                'notes' => $row->notes,
                'csv_row_id' => $row->id,
            ]);

            $entry->compatibilityGroups()->sync(array_unique($groupIds));
        }

        $this->showImportModal = false;
        $this->reset('availableImportId', 'importSearch', 'selectedImportRows');
    }

    public function removeEntry(int $id): void
    {
        $entry = DailyRosterEntry::where('location_id', $this->currentLocationId())->findOrFail($id);
        $entry->delete();
    }

    public function updatedDate(): void
    {
        // Triggers re-render when date changes
    }

    public function with(): array
    {
        $locationId = $this->currentLocationId();

        $entries = $locationId
            ? DailyRosterEntry::query()
                ->where('location_id', $locationId)
                ->whereDate('date', $this->date)
                ->with(['room.roomType', 'compatibilityGroups', 'addons', 'playSessions'])
                ->orderBy('dog_name')
                ->get()
            : collect();

        $rooms = $locationId
            ? Room::query()->where('location_id', $locationId)->with('roomType')->orderBy('number')->get()
            : collect();

        $compatibilityGroups = $locationId
            ? CompatibilityGroup::query()->where('location_id', $locationId)->orderBy('display_order')->get()
            : collect();

        $addons = PlaytimeAddon::query()->where('active', true)->orderBy('sort_order')->get();

        $csvImports = $locationId
            ? CsvImport::query()
                ->where('location_id', $locationId)
                ->where('imported_at', '>=', now()->subDays(30))
                ->orderByDesc('imported_at')
                ->get()
            : collect();

        $importRows = collect();
        if ($locationId && $this->availableImportId) {
            $importRows = CsvRow::query()
                ->where('csv_import_id', $this->availableImportId)
                ->when($this->importSearch !== '', function ($q) {
                    $term = '%'.$this->importSearch.'%';
                    $q->where(function ($q) use ($term) {
                        $q->where('dog_name', 'like', $term)
                            ->orWhere('owner_name', 'like', $term)
                            ->orWhere('lodging_number', 'like', $term)
                            ->orWhere('compatibility_text', 'like', $term);
                    });
                })
                ->orderBy('dog_name')
                ->get();
        }

        return [
            'entries' => $entries,
            'rooms' => $rooms,
            'compatibilityGroups' => $compatibilityGroups,
            'addons' => $addons,
            'csvImports' => $csvImports,
            'importRows' => $importRows,
        ];
    }
}; ?>

<section class="w-full">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <flux:heading size="xl">{{ __('Daily Roster') }}</flux:heading>
            <flux:input type="date" wire:model.live="date" />
        </div>
        @if ($this->currentLocationId())
            <div class="flex gap-2">
                <flux:button variant="primary" wire:click="addManual" icon="plus">
                    {{ __('Add Dog') }}
                </flux:button>
                <flux:button variant="outline" wire:click="openImportModal" icon="arrow-down-tray">
                    {{ __('Import from CSV') }}
                </flux:button>
            </div>
        @endif
    </div>

    @if (! $this->currentLocationId())
        <flux:callout variant="warning" icon="exclamation-triangle">
            {{ __('Please select a location from the switcher above to manage the roster.') }}
        </flux:callout>
    @else
        <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-800">
                    <tr>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Dog Name') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Owner') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Lodging #') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Room Type') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Compatibility Groups') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Addons') }}</th>
                        <th class="px-4 py-3 text-right text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($entries as $entry)
                        <tr wire:key="entry-{{ $entry->id }}">
                            <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $entry->dog_name }}</td>
                            <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $entry->owner_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $entry->lodging_number ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $entry->room?->roomType?->name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($entry->compatibilityGroups as $group)
                                        <flux:badge variant="pill" color="zinc" size="sm" wire:key="entry-{{ $entry->id }}-group-{{ $group->id }}">
                                            {{ $group->name }}
                                        </flux:badge>
                                    @endforeach
                                    @if ($entry->compatibilityGroups->isEmpty())
                                        <span class="text-zinc-400">—</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($entry->addons as $addon)
                                        <flux:badge variant="pill" color="blue" size="sm" wire:key="entry-{{ $entry->id }}-addon-{{ $addon->id }}">
                                            {{ $addon->name }}
                                        </flux:badge>
                                    @endforeach
                                    @if ($entry->addons->isEmpty())
                                        <span class="text-zinc-400">—</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <flux:button variant="ghost" size="sm" wire:click="removeEntry({{ $entry->id }})" icon="trash" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                {{ __('No roster entries for this date. Add a dog or import from CSV.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Add Dog Modal --}}
        <flux:modal wire:model="showAddModal" class="w-full max-w-lg">
            <form wire:submit="saveManual" class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Add Dog') }}</flux:heading>
                    <flux:subheading>{{ __('Add a dog to the daily roster manually.') }}</flux:subheading>
                </div>

                <flux:input wire:model="dogName" :label="__('Dog Name')" required />
                <flux:input wire:model="ownerName" :label="__('Owner Name')" />
                <flux:input wire:model="lodgingNumber" :label="__('Lodging Number')" />
                <flux:select wire:model="roomId" :label="__('Room')">
                    <flux:select.option :value="null">{{ __('Select room') }}</flux:select.option>
                    @foreach ($rooms as $room)
                        <flux:select.option :value="$room->id" wire:key="room-opt-{{ $room->id }}">
                            {{ $room->number }} ({{ $room->roomType?->name ?? '—' }})
                        </flux:select.option>
                    @endforeach
                </flux:select>
                <flux:textarea wire:model="notes" :label="__('Notes')" />

                @if ($compatibilityGroups->isNotEmpty())
                    <flux:field>
                        <flux:label>{{ __('Compatibility Groups') }}</flux:label>
                        <div class="mt-2 space-y-2">
                            @foreach ($compatibilityGroups as $group)
                                <flux:checkbox
                                    wire:model="selectedCompatibilityGroups"
                                    :label="$group->name"
                                    :value="$group->id"
                                    wire:key="compat-{{ $group->id }}"
                                />
                            @endforeach
                        </div>
                    </flux:field>
                @endif

                @if ($addons->isNotEmpty())
                    <flux:field>
                        <flux:label>{{ __('Addons') }}</flux:label>
                        <div class="mt-2 space-y-2">
                            @foreach ($addons as $addon)
                                <flux:checkbox
                                    wire:model="selectedAddons"
                                    :label="$addon->name"
                                    :value="$addon->id"
                                    wire:key="addon-{{ $addon->id }}"
                                />
                            @endforeach
                        </div>
                    </flux:field>
                @endif

                <div class="flex justify-end gap-3">
                    <flux:button variant="ghost" wire:click="$set('showAddModal', false)">{{ __('Cancel') }}</flux:button>
                    <flux:button variant="primary" type="submit">{{ __('Add') }}</flux:button>
                </div>
            </form>
        </flux:modal>

        {{-- Import from CSV Modal --}}
        <flux:modal wire:model="showImportModal" class="w-full max-w-4xl">
            <form wire:submit="importFromCsv" class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Import from CSV') }}</flux:heading>
                    <flux:subheading>{{ __('Select a CSV import and choose which rows to add to the roster.') }}</flux:subheading>
                </div>

                <flux:select wire:model.live="availableImportId" :label="__('CSV Import')">
                    <flux:select.option :value="null">{{ __('Select import') }}</flux:select.option>
                    @foreach ($csvImports as $import)
                        <flux:select.option :value="$import->id" wire:key="csv-import-{{ $import->id }}">
                            {{ $import->original_filename }} ({{ $import->imported_at?->format('M j, Y') }}, {{ $import->row_count }} rows)
                        </flux:select.option>
                    @endforeach
                </flux:select>

                @if ($availableImportId)
                    <flux:input wire:model.live.debounce.300ms="importSearch" :label="__('Filter rows')" placeholder="{{ __('Search dog, owner, lodging...') }}" />

                    <div class="max-h-64 overflow-y-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
                        <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                            <thead class="sticky top-0 bg-zinc-50 dark:bg-zinc-800">
                                <tr>
                                    <th class="w-10 px-2 py-2"></th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Dog') }}</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Owner') }}</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Lodging') }}</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Compatibility') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                                @forelse ($importRows as $row)
                                    <tr wire:key="import-row-{{ $row->id }}">
                                        <td class="px-2 py-2">
                                            <flux:checkbox
                                                wire:model="selectedImportRows"
                                                :value="$row->id"
                                                wire:key="row-cb-{{ $row->id }}"
                                            />
                                        </td>
                                        <td class="px-3 py-2 text-sm text-zinc-900 dark:text-zinc-100">{{ $row->dog_name }}</td>
                                        <td class="px-3 py-2 text-sm text-zinc-600 dark:text-zinc-400">{{ $row->owner_name ?? '—' }}</td>
                                        <td class="px-3 py-2 text-sm text-zinc-600 dark:text-zinc-400">{{ $row->lodging_number ?? '—' }}</td>
                                        <td class="px-3 py-2 text-sm text-zinc-600 dark:text-zinc-400">{{ $row->compatibility_text ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                            {{ __('No rows match the filter.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="flex justify-end gap-3">
                    <flux:button variant="ghost" wire:click="$set('showImportModal', false)">{{ __('Cancel') }}</flux:button>
                    <flux:button variant="primary" type="submit" :disabled="! $availableImportId">
                        {{ __('Import Selected') }}
                    </flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</section>
