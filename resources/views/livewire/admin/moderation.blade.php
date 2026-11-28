<?php

use App\Models\Comment;
use App\Models\GuestbookEntry;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.app')] #[Title('Moderation')] class extends Component {
    use WithPagination, \App\Livewire\Concerns\OwnerOnly;

    /** comments | guestbook */
    #[Url]
    public string $tab = 'comments';

    /** pending | approved */
    #[Url]
    public string $filter = 'pending';

    public function updated(): void
    {
        $this->resetPage();
    }

    private function model(): string
    {
        return $this->tab === 'guestbook' ? GuestbookEntry::class : Comment::class;
    }

    public function approve(int $id): void
    {
        $this->model()::findOrFail($id)->update(['approved_at' => now()]);
    }

    public function unapprove(int $id): void
    {
        $this->model()::findOrFail($id)->update(['approved_at' => null]);
    }

    public function approveAll(): void
    {
        $this->model()::pending()->update(['approved_at' => now()]);
    }

    public function togglePin(int $id): void
    {
        $entry = GuestbookEntry::findOrFail($id);
        $entry->update(['is_pinned' => ! $entry->is_pinned]);
    }

    public function delete(int $id): void
    {
        $this->model()::findOrFail($id)->delete();
    }

    public function with(): array
    {
        $query = $this->model()::query()
            ->with($this->tab === 'guestbook' ? ['user'] : ['user', 'commentable'])
            ->{$this->filter === 'approved' ? 'approved' : 'pending'}()
            ->latest();

        return [
            'items' => $query->paginate(20),
            'pendingCounts' => [
                'comments' => Comment::pending()->count(),
                'guestbook' => GuestbookEntry::pending()->count(),
            ],
        ];
    }
}; ?>

<div class="flex w-full flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Moderation') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Comments and guestbook notes wait here until you approve them.') }}</flux:text>
        </div>
        @if ($filter === 'pending' && $items->total())
            <flux:button wire:click="approveAll" wire:confirm="{{ __('Approve everything waiting here?') }}" icon="check">{{ __('Approve all') }}</flux:button>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-4">
        <div class="flex gap-1 rounded-lg bg-zinc-100 p-1 dark:bg-zinc-800" role="tablist">
            @foreach (['comments' => __('Comments'), 'guestbook' => __('Guestbook')] as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    class="rounded-md px-3 py-1.5 text-sm {{ $tab === $key ? 'bg-white shadow-sm dark:bg-zinc-700' : 'text-zinc-500 hover:text-zinc-800 dark:hover:text-zinc-200' }}">
                    {{ $label }}
                    @if ($pendingCounts[$key])
                        <flux:badge size="sm" color="red" class="ms-1">{{ $pendingCounts[$key] }}</flux:badge>
                    @endif
                </button>
            @endforeach
        </div>
        <flux:select wire:model.live="filter" class="max-w-40">
            <option value="pending">{{ __('Waiting') }}</option>
            <option value="approved">{{ __('Approved') }}</option>
        </flux:select>
    </div>

    <ul class="flex flex-col gap-3">
        @forelse ($items as $item)
            <li wire:key="{{ $tab }}-{{ $item->id }}" class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                            <span class="font-medium">{{ $item->user->name }}</span>
                            <flux:text size="sm">{{ $item->user->email }}</flux:text>
                            <flux:text size="sm">· {{ $item->created_at->diffForHumans() }}</flux:text>
                            @if ($item->user->isBanned())
                                <flux:badge size="sm" color="red">{{ __('Suspended') }}</flux:badge>
                            @endif
                            @if ($tab === 'guestbook' && $item->is_pinned)
                                <flux:badge size="sm" color="yellow" icon="star">{{ __('Pinned') }}</flux:badge>
                            @endif
                        </div>
                        @if ($tab === 'comments')
                            <flux:text size="sm" class="mt-1">
                                {{ __('On') }}
                                @if ($item->commentable instanceof \App\Models\Post)
                                    <a href="{{ route('blog.show', $item->commentable) }}#comments-heading" target="_blank" class="underline">{{ $item->commentable->title }}</a>
                                @else
                                    <span>{{ __('(removed)') }}</span>
                                @endif
                            </flux:text>
                        @endif
                        <p class="mt-3 whitespace-pre-line text-sm">{{ $item->body }}</p>
                    </div>

                    <div class="flex shrink-0 gap-1">
                        @if ($item->isApproved())
                            <flux:button size="sm" wire:click="unapprove({{ $item->id }})" icon="eye-slash">{{ __('Hide') }}</flux:button>
                        @else
                            <flux:button size="sm" variant="primary" wire:click="approve({{ $item->id }})" icon="check">{{ __('Approve') }}</flux:button>
                        @endif
                        @if ($tab === 'guestbook')
                            <flux:button size="sm" variant="ghost" wire:click="togglePin({{ $item->id }})" icon="star" :tooltip="$item->is_pinned ? __('Unpin') : __('Pin')" />
                        @endif
                        <flux:button size="sm" variant="ghost" wire:click="delete({{ $item->id }})" wire:confirm="{{ __('Delete this for good?') }}" icon="trash" :tooltip="__('Delete')" />
                    </div>
                </div>
            </li>
        @empty
            <li class="rounded-xl border border-dashed border-zinc-300 p-10 text-center text-sm text-zinc-500 dark:border-zinc-700">
                {{ $filter === 'pending' ? __('Nothing waiting. Nice.') : __('Nothing approved yet.') }}
            </li>
        @endforelse
    </ul>

    {{ $items->links() }}
</div>
