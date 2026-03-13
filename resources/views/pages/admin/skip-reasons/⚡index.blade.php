<?php

use App\Models\SkipReason;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('Skip Reasons')] class extends Component {
    public bool $showModal = false;
    public ?int $editingId = null;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('boolean')]
    public bool $active = true;

    #[Validate('integer')]
    public int $sortOrder = 0;

    public function create(): void
    {
        $this->reset('editingId', 'name', 'active', 'sortOrder');
        $this->active = true;
        $this->sortOrder = 0;
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $reason = SkipReason::findOrFail($id);
        $this->editingId = $reason->id;
        $this->name = $reason->name;
        $this->active = $reason->active;
        $this->sortOrder = $reason->sort_order;
        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate();

        $data = [
            'name' => $validated['name'],
            'active' => $validated['active'],
            'sort_order' => $validated['sortOrder'],
        ];

        if ($this->editingId) {
            SkipReason::findOrFail($this->editingId)->update($data);
        } else {
            SkipReason::create($data);
        }

        $this->showModal = false;
        $this->reset('editingId', 'name', 'active', 'sortOrder');
    }

    public function toggleActive(int $id): void
    {
        $reason = SkipReason::findOrFail($id);
        $reason->update(['active' => ! $reason->active]);
    }

    public function with(): array
    {
        return [
            'skipReasons' => SkipReason::query()->orderBy('sort_order')->get(),
        ];
    }
}; ?>

<section class="w-full">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <flux:heading size="xl">{{ __('Skip Reasons') }}</flux:heading>
            <flux:subheading>{{ __('Manage global skip reasons for play sessions.') }}</flux:subheading>
        </div>
        <flux:button variant="primary" wire:click="create" icon="plus">
            {{ __('Add Skip Reason') }}
        </flux:button>
    </div>

    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
            <thead class="bg-zinc-50 dark:bg-zinc-800">
                <tr>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Name') }}</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Sort Order') }}</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Status') }}</th>
                    <th class="px-4 py-3 text-right text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($skipReasons as $reason)
                    <tr wire:key="skip-reason-{{ $reason->id }}">
                        <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $reason->name }}</td>
                        <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $reason->sort_order }}</td>
                        <td class="px-4 py-3">
                            <flux:badge :variant="$reason->active ? 'pill' : 'outline'" :color="$reason->active ? 'green' : 'zinc'" size="sm">
                                {{ $reason->active ? __('Active') : __('Inactive') }}
                            </flux:badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <flux:button variant="ghost" size="sm" wire:click="edit({{ $reason->id }})" icon="pencil" />
                                <flux:button variant="ghost" size="sm" wire:click="toggleActive({{ $reason->id }})" :icon="$reason->active ? 'eye-slash' : 'eye'" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            {{ __('No skip reasons yet. Add your first reason to get started.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <flux:modal wire:model="showModal" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $editingId ? __('Edit Skip Reason') : __('Add Skip Reason') }}</flux:heading>
                <flux:subheading>{{ __('Configure the skip reason name and display order.') }}</flux:subheading>
            </div>

            <flux:input wire:model="name" :label="__('Name')" placeholder="Owner requested" required />
            <flux:input wire:model="sortOrder" :label="__('Sort Order')" type="number" min="0" />
            <flux:switch wire:model="active" :label="__('Active')" />

            <div class="flex justify-end gap-3">
                <flux:button variant="ghost" wire:click="$set('showModal', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="primary" type="submit">{{ $editingId ? __('Update') : __('Create') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
