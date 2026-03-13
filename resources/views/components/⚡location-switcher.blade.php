<?php

use App\Models\Location;
use Livewire\Component;

new class extends Component {
    public int $currentLocationId = 0;

    public function mount(): void
    {
        $this->currentLocationId = (int) session('current_location_id', 0);

        if (! $this->currentLocationId) {
            $primary = auth()->user()->primaryLocation();
            if ($primary) {
                $this->currentLocationId = $primary->id;
                session(['current_location_id' => $primary->id]);
            }
        }
    }

    public function updatedCurrentLocationId(int $value): void
    {
        session(['current_location_id' => $value]);
        $this->dispatch('location-changed', locationId: $value);
    }

    public function with(): array
    {
        return [
            'locations' => Location::query()->where('active', true)->orderBy('name')->get(),
        ];
    }
}; ?>

<div>
    @if ($locations->count() > 1)
        <flux:select wire:model.live="currentLocationId" size="sm" class="w-full">
            @foreach ($locations as $location)
                <flux:select.option :value="$location->id" wire:key="loc-{{ $location->id }}">
                    {{ $location->name }}
                </flux:select.option>
            @endforeach
        </flux:select>
    @elseif ($locations->count() === 1)
        <flux:text size="sm" class="px-2 font-medium">{{ $locations->first()->name }}</flux:text>
    @endif
</div>
