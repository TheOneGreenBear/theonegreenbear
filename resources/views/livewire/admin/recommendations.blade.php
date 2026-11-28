<?php

use App\Models\Recommendation;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.app')] #[Title('Recommendations')] class extends Component {
    use WithPagination, \App\Livewire\Concerns\OwnerOnly;

    #[Url]
    public string $status = 'pending';

    #[Url]
    public string $category = '';

    /** Recommendation being replied to. */
    public ?int $editing = null;

    public string $reply = '';

    public string $newStatus = 'considering';

    public function updated($property): void
    {
        if (in_array($property, ['status', 'category'], true)) {
            $this->resetPage();
        }
    }

    public function setStatus(int $id, string $status): void
    {
        abort_unless(array_key_exists($status, Recommendation::STATUSES), 422);

        Recommendation::findOrFail($id)->update(['status' => $status]);
    }

    public function edit(int $id): void
    {
        $rec = Recommendation::findOrFail($id);
        $this->editing = $rec->id;
        $this->reply = (string) $rec->reply;
        $this->newStatus = $rec->status === 'pending' ? 'considering' : $rec->status;
    }

    public function saveReply(): void
    {
        $this->validate([
            'reply' => ['nullable', 'string', 'max:1000'],
            'newStatus' => ['required', Rule::in(array_keys(Recommendation::STATUSES))],
        ]);

        Recommendation::findOrFail($this->editing)->update([
            'reply' => $this->reply ?: null,
            'status' => $this->newStatus,
        ]);

        $this->reset('editing', 'reply');
    }

    public function delete(int $id): void
    {
        Recommendation::findOrFail($id)->delete();
    }

    public function with(): array
    {
        return [
            'recommendations' => Recommendation::with('user')
                ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
                ->when($this->category !== '', fn ($q) => $q->where('category', $this->category))
                ->latest()
                ->paginate(20),
            'counts' => Recommendation::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ];
    }
}; ?>

<div class="flex w-full flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">{{ __('Recommendations') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Things visitors think you should check out. Your status and reply show on their dashboard.') }}</flux:text>
    </div>

    <div class="flex flex-wrap gap-3">
        <flux:select wire:model.live="status" class="max-w-48">
            <option value="">{{ __('All statuses') }}</option>
            @foreach (\App\Models\Recommendation::STATUSES as $key => [$label])
                <option value="{{ $key }}">{{ __($label) }} ({{ $counts[$key] ?? 0 }})</option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="category" class="max-w-40">
            <option value="">{{ __('All types') }}</option>
            @foreach (\App\Models\Recommendation::CATEGORIES as $key => $label)
                <option value="{{ $key }}">{{ __($label) }}</option>
            @endforeach
        </flux:select>
    </div>

    <ul class="flex flex-col gap-3">
        @forelse ($recommendations as $rec)
            <li wire:key="rec-{{ $rec->id }}" class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <flux:badge size="sm">{{ __($rec->categoryLabel()) }}</flux:badge>
                            <flux:badge size="sm" :color="$rec->statusColor()">{{ __($rec->statusLabel()) }}</flux:badge>
                            <flux:text size="sm">{{ __('from :name', ['name' => $rec->user->name]) }} · {{ $rec->created_at->diffForHumans() }}</flux:text>
                        </div>
                        <p class="mt-2 font-medium">
                            @if ($rec->url)
                                <a href="{{ $rec->url }}" target="_blank" rel="noopener nofollow" class="underline">{{ $rec->title }}</a>
                            @else
                                {{ $rec->title }}
                            @endif
                        </p>
                        @if ($rec->note)
                            <p class="mt-1 whitespace-pre-line text-sm text-zinc-600 dark:text-zinc-300">{{ $rec->note }}</p>
                        @endif
                        @if ($rec->reply && $editing !== $rec->id)
                            <p class="mt-2 border-s-2 border-zinc-300 ps-3 text-sm dark:border-zinc-600"><span class="text-zinc-500">{{ __('Your reply:') }}</span> {{ $rec->reply }}</p>
                        @endif
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-1">
                        @if ($rec->status === 'pending')
                            <flux:button size="sm" wire:click="setStatus({{ $rec->id }}, 'considering')">{{ __('Consider it') }}</flux:button>
                        @endif
                        <flux:button size="sm" variant="ghost" icon="chat-bubble-left" wire:click="edit({{ $rec->id }})">{{ __('Reply') }}</flux:button>
                        <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $rec->id }})" wire:confirm="{{ __('Delete this recommendation?') }}" :tooltip="__('Delete')" />
                    </div>
                </div>

                @if ($editing === $rec->id)
                    <form wire:submit="saveReply" class="mt-4 flex flex-col gap-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                        <flux:textarea wire:model="reply" rows="2" :label="__('Reply (the sender sees this)')" />
                        <div class="flex flex-wrap items-end gap-3">
                            <flux:select wire:model="newStatus" :label="__('Status')" class="max-w-48">
                                @foreach (\App\Models\Recommendation::STATUSES as $key => [$label])
                                    <option value="{{ $key }}">{{ __($label) }}</option>
                                @endforeach
                            </flux:select>
                            <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                            <flux:button type="button" variant="ghost" wire:click="$set('editing', null)">{{ __('Cancel') }}</flux:button>
                        </div>
                    </form>
                @endif
            </li>
        @empty
            <li class="rounded-xl border border-dashed border-zinc-300 p-10 text-center text-sm text-zinc-500 dark:border-zinc-700">{{ __('No recommendations here.') }}</li>
        @endforelse
    </ul>

    {{ $recommendations->links() }}
</div>
