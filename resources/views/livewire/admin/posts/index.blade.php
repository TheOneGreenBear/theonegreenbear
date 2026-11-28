<?php

use App\Models\Post;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.app')] #[Title('Blog posts')] class extends Component {
    use WithPagination, \App\Livewire\Concerns\OwnerOnly;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        Post::findOrFail($id)->delete();
    }

    public function with(): array
    {
        $posts = Post::query()
            ->with('tags')
            ->withCount('comments')
            ->when($this->search !== '', fn ($q) => $q->where('title', 'like', "%{$this->search}%"))
            ->when($this->status === 'draft', fn ($q) => $q->whereNull('published_at'))
            ->when($this->status === 'scheduled', fn ($q) => $q->where('published_at', '>', now()))
            ->when($this->status === 'published', fn ($q) => $q->published())
            ->orderByRaw('published_at is null desc')
            ->latest('published_at')
            ->latest('updated_at')
            ->paginate(15);

        return ['posts' => $posts];
    }
}; ?>

<div class="flex w-full flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Blog posts') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Write in Markdown. Leave the publish date empty to keep a draft, or set a future date to schedule.') }}</flux:text>
        </div>
        <flux:button :href="route('admin.posts.create')" variant="primary" icon="plus" wire:navigate>{{ __('New post') }}</flux:button>
    </div>

    <div class="flex flex-wrap gap-3">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Search titles')" class="max-w-xs" />
        <flux:select wire:model.live="status" class="max-w-44">
            <option value="">{{ __('All statuses') }}</option>
            <option value="published">{{ __('Published') }}</option>
            <option value="scheduled">{{ __('Scheduled') }}</option>
            <option value="draft">{{ __('Drafts') }}</option>
        </flux:select>
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 text-xs uppercase text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Title') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="hidden px-4 py-3 font-medium md:table-cell">{{ __('Tags') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Views') }}</th>
                    <th class="hidden px-4 py-3 text-right font-medium sm:table-cell">{{ __('Comments') }}</th>
                    <th class="px-4 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($posts as $post)
                    <tr wire:key="post-{{ $post->id }}">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.posts.edit', $post) }}" wire:navigate class="font-medium hover:underline">{{ $post->title }}</a>
                            <div class="text-xs text-zinc-500">/blog/{{ $post->slug }}</div>
                        </td>
                        <td class="px-4 py-3">
                            @php($status = $post->status())
                            <flux:badge size="sm" :color="['published' => 'green', 'scheduled' => 'yellow', 'draft' => 'zinc'][$status]">{{ ucfirst($status) }}</flux:badge>
                            @if ($post->published_at)
                                <div class="mt-1 text-xs text-zinc-500">{{ $post->published_at->format('j M Y H:i') }}</div>
                            @endif
                        </td>
                        <td class="hidden px-4 py-3 text-xs text-zinc-500 md:table-cell">{{ $post->tags->pluck('name')->implode(', ') ?: '—' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($post->views) }}</td>
                        <td class="hidden px-4 py-3 text-right tabular-nums sm:table-cell">{{ $post->comments_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1">
                                <flux:button size="sm" variant="ghost" icon="eye" :href="route('blog.show', $post)" target="_blank" :tooltip="__('View')" />
                                <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('admin.posts.edit', $post)" wire:navigate :tooltip="__('Edit')" />
                                <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $post->id }})" wire:confirm="{{ __('Delete “:title”? This also removes its comments.', ['title' => $post->title]) }}" :tooltip="__('Delete')" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-zinc-500">{{ __('No posts yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $posts->links() }}
</div>
