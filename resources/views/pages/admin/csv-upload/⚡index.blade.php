<?php

use App\Concerns\HasCurrentLocation;
use App\Models\CsvImport;
use App\Models\CsvRow;
use Carbon\Carbon;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('CSV Upload')] class extends Component {
    use HasCurrentLocation, WithFileUploads;

    public $csvFile = null;

    public string $search = '';

    public ?int $selectedImportId = null;

    private const HEADER_MAP = [
        'dogname' => 'dog_name',
        'name' => 'dog_name',
        'compatibility' => 'compatibility_text',
        'compatibilitytext' => 'compatibility_text',
        'ownername' => 'owner_name',
        'owner' => 'owner_name',
        'startdate' => 'start_date',
        'enddate' => 'end_date',
        'notes' => 'notes',
        'lodgingnumber' => 'lodging_number',
        'lodging' => 'lodging_number',
    ];

    public function upload(): void
    {
        $locationId = $this->currentLocationId();
        if (! $locationId) {
            return;
        }

        $this->validate([
            'csvFile' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $path = $this->csvFile->getRealPath();
        $handle = fopen($path, 'r');
        if (! $handle) {
            $this->addError('csvFile', __('Could not read the uploaded file.'));
            return;
        }

        $headerRow = fgetcsv($handle);
        if (! $headerRow) {
            fclose($handle);
            $this->addError('csvFile', __('The file appears to be empty.'));
            return;
        }

        $normalize = fn (string $h): string => preg_replace('/[\s_-]+/', '', strtolower(trim($h ?? '')));
        $columnIndex = [];
        foreach ($headerRow as $i => $raw) {
            $n = $normalize($raw);
            if (isset(self::HEADER_MAP[$n]) && ! isset($columnIndex[self::HEADER_MAP[$n]])) {
                $columnIndex[self::HEADER_MAP[$n]] = $i;
            }
        }

        $parseDate = function (?string $v): ?string {
            if (! $v || trim($v) === '') {
                return null;
            }
            try {
                return Carbon::parse(trim($v))->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        };

        $import = CsvImport::create([
            'location_id' => $locationId,
            'original_filename' => $this->csvFile->getClientOriginalName(),
            'uploaded_by' => auth()->id(),
            'row_count' => 0,
            'imported_at' => now(),
        ]);

        $rowCount = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $dogName = isset($columnIndex['dog_name']) ? trim($row[$columnIndex['dog_name']] ?? '') : '';
            if ($dogName === '') {
                continue;
            }

            $get = fn (string $key): ?string => isset($columnIndex[$key])
                ? (($v = trim($row[$columnIndex[$key]] ?? '')) !== '' ? $v : null)
                : null;

            CsvRow::create([
                'csv_import_id' => $import->id,
                'dog_name' => $dogName,
                'compatibility_text' => $get('compatibility_text'),
                'owner_name' => $get('owner_name'),
                'start_date' => isset($columnIndex['start_date']) ? $parseDate($row[$columnIndex['start_date']] ?? null) : null,
                'end_date' => isset($columnIndex['end_date']) ? $parseDate($row[$columnIndex['end_date']] ?? null) : null,
                'notes' => $get('notes'),
                'lodging_number' => $get('lodging_number'),
            ]);
            $rowCount++;
        }
        fclose($handle);

        $import->update(['row_count' => $rowCount]);

        $this->reset('csvFile');
        $this->selectedImportId = $import->id;
    }

    public function viewImport(int $id): void
    {
        $this->selectedImportId = $id;
    }

    public function deleteImport(int $id): void
    {
        $import = CsvImport::where('location_id', $this->currentLocationId())->findOrFail($id);
        $import->delete();
        if ($this->selectedImportId === $id) {
            $this->selectedImportId = null;
        }
    }

    public function with(): array
    {
        $locationId = $this->currentLocationId();

        $imports = $locationId
            ? CsvImport::query()
                ->where('location_id', $locationId)
                ->withCount('rows')
                ->with('uploader')
                ->orderByDesc('created_at')
                ->get()
            : collect();

        $rows = collect();
        $rowCount = 0;

        if ($this->selectedImportId && $locationId) {
            $query = CsvRow::query()
                ->where('csv_import_id', $this->selectedImportId)
                ->whereHas('csvImport', fn ($q) => $q->where('location_id', $locationId));

            if ($this->search !== '') {
                $term = '%'.addcslashes($this->search, '%_\\').'%';
                $query->where(function ($q) use ($term) {
                    $q->where('dog_name', 'like', $term)
                        ->orWhere('compatibility_text', 'like', $term)
                        ->orWhere('owner_name', 'like', $term)
                        ->orWhere('lodging_number', 'like', $term);
                });
            }

            $rows = $query->orderBy('dog_name')->get();
            $rowCount = $rows->count();
        }

        return [
            'imports' => $imports,
            'rows' => $rows,
            'rowCount' => $rowCount,
        ];
    }
}; ?>

<section class="w-full">
    <div class="mb-6">
        <flux:heading size="xl">{{ __('CSV Upload') }}</flux:heading>
        <flux:subheading>{{ __('Upload and browse CSV imports for the current location.') }}</flux:subheading>
    </div>

    @if (! $this->currentLocationId())
        <flux:callout variant="warning" icon="exclamation-triangle">
            {{ __('Please select a location from the switcher above to upload and view CSV imports.') }}
        </flux:callout>
    @else
        {{-- Upload area --}}
        <div class="mb-8 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
            <flux:heading size="lg" class="mb-4">{{ __('Upload CSV') }}</flux:heading>
            <form wire:submit="upload" class="flex flex-wrap items-end gap-4">
                <flux:field class="min-w-64 flex-1">
                    <flux:label>{{ __('CSV File') }}</flux:label>
                    <flux:input type="file" wire:model="csvFile" accept=".csv,.txt" />
                    <flux:error name="csvFile" />
                </flux:field>
                <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="upload">{{ __('Upload') }}</span>
                    <span wire:loading wire:target="upload">{{ __('Uploading…') }}</span>
                </flux:button>
            </form>
        </div>

        {{-- Past imports --}}
        <div class="mb-8">
            <flux:heading size="lg" class="mb-4">{{ __('Past Imports') }}</flux:heading>
            <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                    <thead class="bg-zinc-50 dark:bg-zinc-800">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Filename') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Rows') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Uploaded By') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Date') }}</th>
                            <th class="px-4 py-3 text-right text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse ($imports as $import)
                            <tr wire:key="import-{{ $import->id }}" class="{{ $selectedImportId === $import->id ? 'bg-zinc-100 dark:bg-zinc-800/50' : '' }}">
                                <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $import->original_filename }}</td>
                                <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $import->rows_count }}</td>
                                <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $import->uploader?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $import->created_at->format('M j, Y g:i A') }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <flux:button variant="ghost" size="sm" wire:click="viewImport({{ $import->id }})" icon="eye" />
                                        <flux:button variant="ghost" size="sm" wire:click="deleteImport({{ $import->id }})" wire:confirm="{{ __('Delete this import and all its rows?') }}" icon="trash" />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                    {{ __('No imports yet. Upload a CSV file to get started.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Selected import rows --}}
        @if ($selectedImportId)
            <div>
                <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
                    <flux:heading size="lg">{{ __('Import Rows') }}</flux:heading>
                    <flux:field class="w-64">
                        <flux:input wire:model.live.debounce.300ms="search" placeholder="{{ __('Search rows…') }}" icon="magnifying-glass" />
                    </flux:field>
                </div>
                <div class="overflow-x-auto overflow-y-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                    <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                        <thead class="bg-zinc-50 dark:bg-zinc-800">
                            <tr>
                                <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Dog Name') }}</th>
                                <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Compatibility') }}</th>
                                <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Owner') }}</th>
                                <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Start Date') }}</th>
                                <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('End Date') }}</th>
                                <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Lodging') }}</th>
                                <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Notes') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                            @forelse ($rows as $row)
                                <tr wire:key="row-{{ $row->id }}">
                                    <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $row->dog_name }}</td>
                                    <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $row->compatibility_text ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $row->owner_name ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $row->start_date?->format('M j, Y') ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $row->end_date?->format('M j, Y') ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $row->lodging_number ?? '—' }}</td>
                                    <td class="max-w-xs truncate px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400" title="{{ $row->notes }}">{{ $row->notes ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                        {{ $search ? __('No rows match your search.') : __('No rows in this import.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($rowCount > 0)
                    <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Showing :count row(s).', ['count' => $rowCount]) }}</p>
                @endif
            </div>
        @endif
    @endif
</section>
