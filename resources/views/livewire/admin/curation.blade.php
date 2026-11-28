<?php

use App\Models\AnimeEntry;
use App\Models\GithubRepo;
use App\Models\SteamGame;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.app')] #[Title('Curation')] class extends Component {
    use WithPagination, \App\Livewire\Concerns\OwnerOnly;

    /** Tab => [model, label column, sort column]. */
    private const SOURCES = [
        'projects' => [GithubRepo::class, 'name', 'pushed_at'],
        'games' => [SteamGame::class, 'name', 'playtime_forever'],
        'anime' => [AnimeEntry::class, 'title', 'list_updated_at'],
    ];

    #[Url]
    public string $tab = 'projects';

    #[Url]
    public string $search = '';

    /** '', 'hidden', 'pinned' */
    #[Url]
    public string $filter = '';

    public ?int $noteFor = null;

    public string $note = '';

    public function updated($property): void
    {
        if (in_array($property, ['tab', 'search', 'filter'], true)) {
            $this->resetPage();
            $this->noteFor = null;
        }
    }

    private function source(): array
    {
        return self::SOURCES[$this->tab] ?? self::SOURCES['projects'];
    }

    private function find(int $id)
    {
        return $this->source()[0]::findOrFail($id);
    }

    public function toggle(int $id, string $field): void
    {
        abort_unless(in_array($field, ['is_hidden', 'is_pinned'], true), 422);

        $item = $this->find($id);
        $item->update([$field => ! $item->{$field}]);
    }

    public function editNote(int $id): void
    {
        $this->noteFor = $id;
        $this->note = (string) $this->find($id)->owner_note;
    }

    public function saveNote(): void
    {
        $this->validate(['note' => ['nullable', 'string', 'max:500']]);
        $this->find($this->noteFor)->update(['owner_note' => $this->note ?: null]);
        $this->reset('noteFor', 'note');
    }

    public function with(): array
    {
        [$model, $label, $sort] = $this->source();

        return [
            'items' => $model::query()
                ->when($this->search !== '', fn ($q) => $q->where($label, 'like', "%{$this->search}%"))
                ->when($this->filter === 'hidden', fn ($q) => $q->where('is_hidden', true))
                ->when($this->filter === 'pinned', fn ($q) => $q->where('is_pinned', true))
                ->orderByDesc('is_pinned')
                ->orderByDesc($sort)
                ->paginate(30),
            'labelColumn' => $label,
        ];
    }
}; ?>

<div class="flex w-full flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">{{ __('Curation') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Hide synced items from the public pages, pin favourites to the top and add a short note. Syncs never undo these.') }}</flux:text>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <div class="flex gap-1 rounded-lg bg-zinc-100 p-1 dark:bg-zinc-800" role="tablist">
            @foreach (['projects' => __('Projects'), 'games' => __('Games'), 'anime' => __('Anime')] as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    class="rounded-md px-3 py-1.5 text-sm {{ $tab === $key ? 'bg-white shadow-sm dark:bg-zinc-700' : 'text-zinc-500 hover:text-zinc-800 dark:hover:text-zinc-200' }}">{{ $label }}</button>
            @endforeach
        </div>
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Search')" class="max-w-xs" />
        <flux:select wire:model.live="filter" class="max-w-40">
            <option value="">{{ __('Everything') }}</option>
            <option value="pinned">{{ __('Pinned') }}</option>
            <option value="hidden">{{ __('Hidden') }}</option>
        </flux:select>
    </div>

    <ul class="flex flex-col divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
        @forelse ($items as $item)
            <li wire:key="{{ $tab }}-{{ $item->id }}" class="p-4 {{ $item->is_hidden ? 'opacity-60' : '' }}">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <a href="{{ $item->favouriteUrl() }}" target="_blank" rel="noopener" class="truncate font-medium hover:underline">{{ $item->favouriteLabel() }}</a>
                            @if ($item->is_pinned) <flux:badge size="sm" color="yellow" icon="star">{{ __('Pinned') }}</flux:badge> @endif
                            @if ($item->is_hidden) <flux:badge size="sm" color="zinc" icon="eye-slash">{{ __('Hidden') }}</flux:badge> @endif
                        </div>
                        <flux:text size="sm" class="mt-0.5">
                            @switch($tab)
                                @case('projects') {{ $item->language ?? __('No language') }} · {{ $item->pushed_at?->diffForHumans() }} @break
                                @case('games') {{ \App\Models\SteamGame::hours($item->playtime_forever) }} h @break
                                @case('anime') {{ \App\Models\AnimeEntry::STATUSES[$item->status] ?? $item->status }} · {{ $item->score ? $item->score.'/10' : __('Unscored') }} @break
                            @endswitch
                        </flux:text>
                        @if ($item->owner_note && $noteFor !== $item->id)
                            <p class="mt-1 text-sm italic text-zinc-600 dark:text-zinc-300">“{{ $item->owner_note }}”</p>
                        @endif
                    </div>
                    <div class="flex shrink-0 gap-1">
                        <flux:button size="sm" :variant="$item->is_pinned ? 'primary' : 'ghost'" icon="star" wire:click="toggle({{ $item->id }}, 'is_pinned')" :tooltip="$item->is_pinned ? __('Unpin') : __('Pin to top')" />
                        <flux:button size="sm" :variant="$item->is_hidden ? 'primary' : 'ghost'" icon="eye-slash" wire:click="toggle({{ $item->id }}, 'is_hidden')" :tooltip="$item->is_hidden ? __('Show again') : __('Hide')" />
                        <flux:button size="sm" variant="ghost" icon="chat-bubble-bottom-center-text" wire:click="editNote({{ $item->id }})" :tooltip="__('Note')" />
                    </div>
                </div>
                @if ($noteFor === $item->id)
                    <form wire:submit="saveNote" class="mt-3 flex flex-wrap items-end gap-2">
                        <flux:input wire:model="note" :label="__('Note (shown on the public page)')" class="min-w-64 flex-1" maxlength="500" />
                        <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                        <flux:button type="button" variant="ghost" wire:click="$set('noteFor', null)">{{ __('Cancel') }}</flux:button>
                    </form>
                @endif
            </li>
        @empty
            <li class="p-10 text-center text-sm text-zinc-500">{{ __('Nothing synced here yet. Run a sync from Integrations.') }}</li>
        @endforelse
    </ul>

    {{ $items->links() }}
</div>
