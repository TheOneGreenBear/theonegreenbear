<?php

use App\Models\UsesItem;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app')] #[Title('Uses')] class extends Component {
    use \App\Livewire\Concerns\OwnerOnly;

    public ?int $editing = null;

    public string $category = '';
    public string $name = '';
    public string $description = '';
    public string $url = '';

    public function edit(int $id): void
    {
        $item = UsesItem::findOrFail($id);
        $this->editing = $item->id;
        $this->category = $item->category;
        $this->name = $item->name;
        $this->description = (string) $item->description;
        $this->url = (string) $item->url;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'category' => ['required', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'url' => ['nullable', 'url:http,https', 'max:255'],
        ]);

        $validated = array_map(fn ($value) => $value === '' ? null : $value, $validated);

        if ($this->editing) {
            UsesItem::findOrFail($this->editing)->update($validated);
        } else {
            UsesItem::create($validated + [
                'sort_order' => (int) UsesItem::where('category', $validated['category'])->max('sort_order') + 1,
            ]);
        }

        // Keep the category for quick entry of several items in a row.
        $this->reset('editing', 'name', 'description', 'url');
    }

    public function cancel(): void
    {
        $this->reset('editing', 'category', 'name', 'description', 'url');
        $this->resetValidation();
    }

    /** Swap an item with its neighbour in the same category. */
    public function move(int $id, int $direction): void
    {
        $item = UsesItem::findOrFail($id);
        $siblings = UsesItem::where('category', $item->category)->orderBy('sort_order')->orderBy('name')->get()->values();
        $index = $siblings->search(fn ($s) => $s->is($item));
        $swap = $siblings->get($index + ($direction < 0 ? -1 : 1));

        if (! $swap) {
            return;
        }

        // Normalise positions first so ties can't stop the swap.
        $siblings->each(fn ($s, $i) => $s->update(['sort_order' => $i]));
        [$a, $b] = [$item->fresh(), $swap->fresh()];
        $a->update(['sort_order' => $b->sort_order]);
        $b->update(['sort_order' => $index]);
    }

    public function delete(int $id): void
    {
        UsesItem::findOrFail($id)->delete();
    }

    public function with(): array
    {
        $items = UsesItem::orderBy('category')->orderBy('sort_order')->orderBy('name')->get();

        return [
            'groups' => $items->groupBy('category'),
            'categories' => $items->pluck('category')->unique()->values(),
        ];
    }
}; ?>

<div class="flex w-full flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">{{ __('Uses') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Your setup, grouped by category, on the public Uses page.') }}</flux:text>
    </div>

    <form wire:submit="save" class="grid gap-4 rounded-xl border border-zinc-200 p-5 sm:grid-cols-2 lg:grid-cols-[12rem_1fr_1fr_1fr_auto] lg:items-end dark:border-zinc-700">
        <flux:input wire:model="category" :label="__('Category')" list="uses-categories" :placeholder="__('Desk')" required />
        <datalist id="uses-categories">
            @foreach ($categories as $name)
                <option value="{{ $name }}"></option>
            @endforeach
        </datalist>
        <flux:input wire:model="name" :label="__('Name')" required />
        <flux:input wire:model="description" :label="__('Description')" />
        <flux:input wire:model="url" type="url" :label="__('Link')" placeholder="https://" />
        <div class="flex gap-2">
            <flux:button type="submit" variant="primary">{{ $editing ? __('Update') : __('Add') }}</flux:button>
            @if ($editing)
                <flux:button type="button" variant="ghost" wire:click="cancel">{{ __('Cancel') }}</flux:button>
            @endif
        </div>
    </form>

    @forelse ($groups as $category => $items)
        <section>
            <flux:heading size="lg" level="2" class="mb-2">{{ $category }}</flux:heading>
            <ul class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                @foreach ($items as $item)
                    <li wire:key="uses-{{ $item->id }}" class="flex items-center justify-between gap-3 p-3 {{ $editing === $item->id ? 'bg-zinc-50 dark:bg-zinc-800' : '' }}">
                        <div class="min-w-0">
                            <div class="truncate text-sm font-medium">{{ $item->name }}</div>
                            @if ($item->description)
                                <div class="truncate text-xs text-zinc-500">{{ $item->description }}</div>
                            @endif
                        </div>
                        <div class="flex shrink-0 gap-1">
                            <flux:button size="sm" variant="ghost" icon="arrow-up" wire:click="move({{ $item->id }}, -1)" :disabled="$loop->first" :aria-label="__('Move up')" />
                            <flux:button size="sm" variant="ghost" icon="arrow-down" wire:click="move({{ $item->id }}, 1)" :disabled="$loop->last" :aria-label="__('Move down')" />
                            <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $item->id }})" :aria-label="__('Edit')" />
                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $item->id }})" wire:confirm="{{ __('Remove :name?', ['name' => $item->name]) }}" :aria-label="__('Delete')" />
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center text-sm text-zinc-500 dark:border-zinc-700">{{ __('Nothing listed yet. Add your first item above.') }}</div>
    @endforelse
</div>
