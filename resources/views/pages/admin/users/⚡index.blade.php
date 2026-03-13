<?php

use App\Models\Invite;
use App\Models\User;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Spatie\Permission\Models\Role;

new #[Title('Manage Users')] class extends Component {
    public string $search = '';

    public bool $showInviteModal = false;
    public bool $showRoleModal = false;

    #[Validate('required|email')]
    public string $inviteEmail = '';

    public ?int $inviteRoleId = null;

    public ?int $editingUserId = null;

    /** @var array<int, string> */
    public array $selectedRoles = [];

    public function invite(): void
    {
        $this->reset('inviteEmail', 'inviteRoleId');
        $this->showInviteModal = true;
    }

    public function sendInvite(): void
    {
        $this->validate([
            'inviteEmail' => 'required|email',
        ]);

        Invite::create([
            'email' => $this->inviteEmail,
            'token' => \Illuminate\Support\Str::random(64),
            'invited_by' => auth()->id(),
            'role_id' => $this->inviteRoleId,
            'expires_at' => now()->addDays(7),
        ]);

        $this->showInviteModal = false;
        $this->reset('inviteEmail', 'inviteRoleId');
    }

    public function editRoles(int $userId): void
    {
        $user = User::findOrFail($userId);
        $this->editingUserId = $user->id;
        $this->selectedRoles = $user->roles->pluck('name')->all();
        $this->showRoleModal = true;
    }

    public function saveRoles(): void
    {
        $user = User::findOrFail($this->editingUserId);
        $user->syncRoles($this->selectedRoles);
        $this->showRoleModal = false;
        $this->reset('editingUserId', 'selectedRoles');
    }

    public function with(): array
    {
        $users = User::query()
            ->with('roles')
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('email', 'like', "%{$this->search}%"))
            ->orderBy('name')
            ->get();

        $pendingInvites = Invite::query()
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('created_at')
            ->get();

        return [
            'users' => $users,
            'pendingInvites' => $pendingInvites,
            'roles' => Role::orderBy('name')->get(),
        ];
    }
}; ?>

<section class="w-full">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <flux:heading size="xl">{{ __('Users') }}</flux:heading>
            <flux:subheading>{{ __('Manage users, roles, and invitations.') }}</flux:subheading>
        </div>
        <flux:button variant="primary" wire:click="invite" icon="plus">
            {{ __('Invite User') }}
        </flux:button>
    </div>

    <div class="mb-4">
        <flux:input wire:model.live.debounce.300ms="search" placeholder="{{ __('Search users...') }}" icon="magnifying-glass" />
    </div>

    @if ($pendingInvites->count())
        <div class="mb-6">
            <flux:heading size="sm" class="mb-2">{{ __('Pending Invitations') }}</flux:heading>
            <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                    <thead class="bg-zinc-50 dark:bg-zinc-800">
                        <tr>
                            <th class="px-4 py-2 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Email') }}</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Expires') }}</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Link') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @foreach ($pendingInvites as $inv)
                            <tr wire:key="invite-{{ $inv->id }}">
                                <td class="px-4 py-2 text-sm">{{ $inv->email }}</td>
                                <td class="px-4 py-2 text-sm text-zinc-500">{{ $inv->expires_at->diffForHumans() }}</td>
                                <td class="px-4 py-2 text-sm">
                                    <flux:button
                                        variant="ghost"
                                        size="xs"
                                        icon="clipboard"
                                        x-on:click="navigator.clipboard.writeText('{{ route('register', ['token' => $inv->token]) }}')"
                                    >
                                        {{ __('Copy') }}
                                    </flux:button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
            <thead class="bg-zinc-50 dark:bg-zinc-800">
                <tr>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Name') }}</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Email') }}</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Roles') }}</th>
                    <th class="px-4 py-3 text-right text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($users as $u)
                    <tr wire:key="user-{{ $u->id }}">
                        <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $u->name }}</td>
                        <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $u->email }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @forelse ($u->roles as $role)
                                    <flux:badge size="sm" variant="outline">{{ $role->name }}</flux:badge>
                                @empty
                                    <flux:text size="sm" class="italic text-zinc-400">{{ __('None') }}</flux:text>
                                @endforelse
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <flux:button variant="ghost" size="sm" wire:click="editRoles({{ $u->id }})" icon="pencil" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-sm text-zinc-500">{{ __('No users found.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Invite Modal --}}
    <flux:modal wire:model="showInviteModal" class="w-full max-w-md">
        <form wire:submit="sendInvite" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Invite User') }}</flux:heading>
                <flux:subheading>{{ __('Send an invitation link via email address.') }}</flux:subheading>
            </div>

            <flux:input wire:model="inviteEmail" :label="__('Email')" type="email" required placeholder="user@example.com" />

            <flux:select wire:model="inviteRoleId" :label="__('Assign Role (optional)')">
                <flux:select.option :value="null">{{ __('No role') }}</flux:select.option>
                @foreach ($roles as $role)
                    <flux:select.option :value="$role->id" wire:key="invite-role-{{ $role->id }}">{{ $role->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <div class="flex justify-end gap-3">
                <flux:button variant="ghost" wire:click="$set('showInviteModal', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="primary" type="submit">{{ __('Create Invite') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Role Assignment Modal --}}
    <flux:modal wire:model="showRoleModal" class="w-full max-w-md">
        <form wire:submit="saveRoles" class="space-y-6">
            <flux:heading size="lg">{{ __('Assign Roles') }}</flux:heading>

            <div class="space-y-2">
                @foreach ($roles as $role)
                    <flux:checkbox
                        wire:model="selectedRoles"
                        :label="$role->name"
                        :value="$role->name"
                        wire:key="role-assign-{{ $role->id }}"
                    />
                @endforeach
            </div>

            <div class="flex justify-end gap-3">
                <flux:button variant="ghost" wire:click="$set('showRoleModal', false)">{{ __('Cancel') }}</flux:button>
                <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
