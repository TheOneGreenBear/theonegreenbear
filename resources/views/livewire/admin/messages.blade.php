<?php

use App\Models\ContactMessage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.app')] #[Title('Messages')] class extends Component {
    use WithPagination, \App\Livewire\Concerns\OwnerOnly;

    #[Url]
    public ?int $open = null;

    #[Url]
    public bool $unreadOnly = false;

    public function mount(): void
    {
        if ($this->open) {
            $this->show($this->open);
        }
    }

    public function updatedUnreadOnly(): void
    {
        $this->resetPage();
    }

    public function show(int $id): void
    {
        $message = ContactMessage::findOrFail($id);
        $message->read_at ??= now();
        $message->save();

        $this->open = $message->id;
    }

    public function markUnread(int $id): void
    {
        ContactMessage::findOrFail($id)->update(['read_at' => null]);
        $this->open = null;
    }

    public function markAllRead(): void
    {
        ContactMessage::unread()->update(['read_at' => now()]);
    }

    public function delete(int $id): void
    {
        ContactMessage::findOrFail($id)->delete();

        if ($this->open === $id) {
            $this->open = null;
        }
    }

    public function with(): array
    {
        return [
            'messages' => ContactMessage::when($this->unreadOnly, fn ($q) => $q->unread())->latest()->paginate(20),
            'current' => $this->open ? ContactMessage::find($this->open) : null,
            'unread' => ContactMessage::unread()->count(),
        ];
    }
}; ?>

<div class="flex w-full flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Messages') }}</flux:heading>
            <flux:text class="mt-1">{{ trans_choice(':count unread message|:count unread messages', $unread) }}</flux:text>
        </div>
        <div class="flex items-center gap-4">
            <flux:switch wire:model.live="unreadOnly" :label="__('Unread only')" />
            @if ($unread)
                <flux:button size="sm" wire:click="markAllRead" icon="check">{{ __('Mark all read') }}</flux:button>
            @endif
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-[22rem_1fr]">
        <ul class="flex flex-col divide-y divide-zinc-200 overflow-hidden rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
            @forelse ($messages as $message)
                <li wire:key="msg-{{ $message->id }}">
                    <button type="button" wire:click="show({{ $message->id }})" class="block w-full p-4 text-left transition hover:bg-zinc-50 dark:hover:bg-zinc-800 {{ $open === $message->id ? 'bg-zinc-100 dark:bg-zinc-800' : '' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="truncate text-sm {{ $message->read_at ? '' : 'font-semibold' }}">
                                @unless ($message->read_at)<span class="me-1 inline-block size-2 rounded-full bg-red-500" aria-label="{{ __('Unread') }}"></span>@endunless
                                {{ $message->name }}
                            </span>
                            <span class="shrink-0 text-xs text-zinc-500">{{ $message->created_at->diffForHumans(short: true) }}</span>
                        </div>
                        <p class="mt-1 truncate text-sm text-zinc-600 dark:text-zinc-300">{{ $message->subject }}</p>
                    </button>
                </li>
            @empty
                <li class="p-10 text-center text-sm text-zinc-500">{{ __('Inbox zero.') }}</li>
            @endforelse
        </ul>

        <section class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
            @if ($current)
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <flux:heading size="lg" level="2">{{ $current->subject }}</flux:heading>
                        <flux:text class="mt-1">
                            {{ $current->name }} &lt;{{ $current->email }}&gt; · {{ $current->created_at->format('j M Y, H:i') }}
                            @if ($current->user_id) · <flux:badge size="sm">{{ __('Registered user') }}</flux:badge> @endif
                        </flux:text>
                    </div>
                    <div class="flex gap-1">
                        <flux:button size="sm" variant="primary" icon="envelope" href="mailto:{{ $current->email }}?subject={{ rawurlencode('Re: '.$current->subject) }}">{{ __('Reply') }}</flux:button>
                        <flux:button size="sm" variant="ghost" wire:click="markUnread({{ $current->id }})" icon="envelope-open" :tooltip="__('Mark unread')" />
                        <flux:button size="sm" variant="ghost" wire:click="delete({{ $current->id }})" wire:confirm="{{ __('Delete this message?') }}" icon="trash" :tooltip="__('Delete')" />
                    </div>
                </div>
                <div class="mt-6 whitespace-pre-line text-sm leading-relaxed">{{ $current->body }}</div>
            @else
                <flux:text class="py-16 text-center">{{ __('Pick a message to read it.') }}</flux:text>
            @endif
        </section>
    </div>

    {{ $messages->links() }}
</div>
