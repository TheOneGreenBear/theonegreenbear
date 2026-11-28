<?php

use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.app')] #[Title('Users')] class extends Component {
    use WithPagination, \App\Livewire\Concerns\OwnerOnly;

    #[Url]
    public string $search = '';

    /** '', 'suspended', 'unverified' */
    #[Url]
    public string $filter = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    /** The owner's own account is never changed from here. */
    private function target(int $id): User
    {
        $user = User::findOrFail($id);
        abort_if($user->is(auth()->user()) || $user->isOwner(), 403);

        return $user;
    }

    public function suspend(int $id): void
    {
        $this->target($id)->forceFill(['banned_at' => now()])->save();
    }

    public function restore(int $id): void
    {
        $this->target($id)->forceFill(['banned_at' => null])->save();
    }

    public function verify(int $id): void
    {
        $this->target($id)->markEmailAsVerified();
    }

    /** Remove everything the user wrote but keep the account (for spam). */
    public function purge(int $id): void
    {
        $user = $this->target($id);
        $user->comments()->delete();
        $user->guestbookEntries()->delete();
        $user->recommendations()->delete();
    }

    public function delete(int $id): void
    {
        $this->target($id)->delete();
    }

    public function with(): array
    {
        return [
            'users' => User::query()
                ->withCount(['comments', 'guestbookEntries', 'recommendations', 'favourites'])
                ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('name', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%")))
                ->when($this->filter === 'suspended', fn ($q) => $q->whereNotNull('banned_at'))
                ->when($this->filter === 'unverified', fn ($q) => $q->whereNull('email_verified_at'))
                ->latest()
                ->paginate(25),
            'total' => User::count(),
        ];
    }
}; ?>

<div class="flex w-full flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">{{ __('Users') }}</flux:heading>
        <flux:text class="mt-1">{{ trans_choice(':count registered account|:count registered accounts', $total) }}. {{ __('Suspended users are logged out and can\'t sign back in.') }}</flux:text>
    </div>

    <div class="flex flex-wrap gap-3">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Name or email')" class="max-w-xs" />
        <flux:select wire:model.live="filter" class="max-w-44">
            <option value="">{{ __('Everyone') }}</option>
            <option value="suspended">{{ __('Suspended') }}</option>
            <option value="unverified">{{ __('Unverified') }}</option>
        </flux:select>
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 text-xs uppercase text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('User') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="hidden px-4 py-3 font-medium md:table-cell">{{ __('Activity') }}</th>
                    <th class="hidden px-4 py-3 font-medium sm:table-cell">{{ __('Joined') }}</th>
                    <th class="px-4 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($users as $user)
                    <tr wire:key="user-{{ $user->id }}">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <flux:avatar size="sm" :initials="$user->initials()" />
                                <div class="min-w-0">
                                    <div class="truncate font-medium">{{ $user->name }}</div>
                                    <div class="truncate text-xs text-zinc-500">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @if ($user->isOwner())
                                    <flux:badge size="sm" color="blue">{{ __('Owner') }}</flux:badge>
                                @endif
                                @if ($user->isBanned())
                                    <flux:badge size="sm" color="red">{{ __('Suspended') }}</flux:badge>
                                @endif
                                @if ($user->email_verified_at)
                                    <flux:badge size="sm" color="green">{{ __('Verified') }}</flux:badge>
                                @else
                                    <flux:badge size="sm" color="zinc">{{ __('Unverified') }}</flux:badge>
                                @endif
                            </div>
                        </td>
                        <td class="hidden px-4 py-3 text-xs text-zinc-500 md:table-cell">
                            {{ $user->comments_count }} {{ __('comments') }} · {{ $user->guestbook_entries_count }} {{ __('notes') }} · {{ $user->recommendations_count }} {{ __('recs') }} · {{ $user->favourites_count }} {{ __('saved') }}
                        </td>
                        <td class="hidden px-4 py-3 text-xs text-zinc-500 sm:table-cell">{{ $user->created_at->format('j M Y') }}</td>
                        <td class="px-4 py-3 text-right">
                            @unless ($user->isOwner())
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" :aria-label="__('Actions for :name', ['name' => $user->name])" />
                                    <flux:menu>
                                        @if (! $user->email_verified_at)
                                            <flux:menu.item icon="check-badge" wire:click="verify({{ $user->id }})">{{ __('Mark verified') }}</flux:menu.item>
                                        @endif
                                        @if ($user->isBanned())
                                            <flux:menu.item icon="arrow-uturn-left" wire:click="restore({{ $user->id }})">{{ __('Lift suspension') }}</flux:menu.item>
                                        @else
                                            <flux:menu.item icon="no-symbol" wire:click="suspend({{ $user->id }})">{{ __('Suspend') }}</flux:menu.item>
                                        @endif
                                        <flux:menu.item icon="sparkles" wire:click="purge({{ $user->id }})" wire:confirm="{{ __('Delete all comments, guestbook notes and recommendations by :name?', ['name' => $user->name]) }}">{{ __('Remove their content') }}</flux:menu.item>
                                        <flux:menu.separator />
                                        <flux:menu.item icon="trash" variant="danger" wire:click="delete({{ $user->id }})" wire:confirm="{{ __('Delete :name and everything they posted? This can\'t be undone.', ['name' => $user->name]) }}">{{ __('Delete account') }}</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-zinc-500">{{ __('No users found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $users->links() }}
</div>
