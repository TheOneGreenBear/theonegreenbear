<?php

use App\Models\Post;
use App\Models\Tag;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app')] #[Title('Edit post')] class extends Component {
    use \App\Livewire\Concerns\OwnerOnly;

    public ?Post $post = null;

    public string $title = '';
    public string $slug = '';
    public string $excerpt = '';
    public string $body = '';
    public string $cover_url = '';
    public string $tags = '';

    /** "Y-m-d\TH:i" for the datetime-local input; empty = draft. */
    public string $published_at = '';

    public bool $preview = false;

    public function mount(?Post $post = null): void
    {
        if ($post?->exists) {
            $this->post = $post;
            $this->fill($post->only('title', 'slug', 'body'));
            $this->excerpt = (string) $post->excerpt;
            $this->cover_url = (string) $post->cover_url;
            $this->tags = $post->tags->pluck('name')->implode(', ');
            $this->published_at = $post->published_at?->format('Y-m-d\TH:i') ?? '';
        }
    }

    public function updatedTitle(string $value): void
    {
        // Follow the title until the post has been saved once, so links never break afterwards.
        if (! $this->post) {
            $this->slug = Str::slug($value);
        }
    }

    public function publishNow(): void
    {
        $this->published_at = now()->format('Y-m-d\TH:i');
        $this->save();
    }

    public function unpublish(): void
    {
        $this->published_at = '';
        $this->save();
    }

    public function save(): void
    {
        $this->slug = Str::slug($this->slug ?: $this->title);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:200', Rule::unique('posts', 'slug')->ignore($this->post?->id)],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'cover_url' => ['nullable', 'url:http,https', 'max:255'],
            'tags' => ['nullable', 'string', 'max:255'],
            'published_at' => ['nullable', 'date'],
        ]);

        $post = $this->post ?? new Post;
        $post->fill([
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'excerpt' => $validated['excerpt'] ?: null,
            'body' => $validated['body'],
            'cover_url' => $validated['cover_url'] ?: null,
            'published_at' => $validated['published_at'] ? Carbon::parse($validated['published_at']) : null,
        ])->save();

        $post->tags()->sync(Tag::fromList($this->tags)->pluck('id'));

        // Drop tags nothing uses any more, so the blog's tag list stays tidy.
        Tag::doesntHave('posts')->delete();

        $created = ! $this->post;
        $this->post = $post;

        session()->flash('post_status', match ($post->status()) {
            'published' => __('Saved and live.'),
            'scheduled' => __('Saved. It goes live :when.', ['when' => $post->published_at->diffForHumans()]),
            default => __('Draft saved.'),
        });

        // The edit address uses the slug, so move to the new one when it changes.
        if ($created || $post->wasChanged('slug')) {
            $this->redirectRoute('admin.posts.edit', $post, navigate: true);
        }
    }

    public function with(): array
    {
        return [
            'html' => $this->preview ? Str::markdown($this->body, ['html_input' => 'escape', 'allow_unsafe_links' => false]) : '',
            'words' => str_word_count(strip_tags($this->body)),
        ];
    }
}; ?>

<div class="flex w-full flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:button size="sm" variant="ghost" icon="arrow-left" :href="route('admin.posts.index')" wire:navigate class="-ms-2 mb-2">{{ __('All posts') }}</flux:button>
            <flux:heading size="xl" level="1">{{ $post ? __('Edit post') : __('New post') }}</flux:heading>
            @if ($post)
                <flux:text class="mt-1">
                    @php($status = $post->status())
                    <flux:badge size="sm" :color="['published' => 'green', 'scheduled' => 'yellow', 'draft' => 'zinc'][$status]">{{ ucfirst($status) }}</flux:badge>
                    <span class="ms-2">{{ __('Last saved :time', ['time' => $post->updated_at->diffForHumans()]) }}</span>
                </flux:text>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($post)
                <flux:button :href="route('blog.show', $post)" target="_blank" icon="eye">{{ $post->isPublished() ? __('View') : __('Preview on site') }}</flux:button>
                @if ($post->isPublished())
                    <flux:button wire:click="unpublish" icon="eye-slash">{{ __('Unpublish') }}</flux:button>
                @endif
            @endif
            @if (! $post?->isPublished())
                <flux:button wire:click="publishNow" icon="paper-airplane">{{ __('Publish now') }}</flux:button>
            @endif
            <flux:button wire:click="save" variant="primary" icon="check">{{ __('Save') }}</flux:button>
        </div>
    </div>

    @if (session('post_status'))
        <flux:callout variant="success" icon="check-circle" :heading="session('post_status')" />
    @endif

    <form wire:submit="save" class="grid gap-6 lg:grid-cols-[1fr_20rem]">
        <div class="flex min-w-0 flex-col gap-6">
            <flux:input wire:model.live.debounce.400ms="title" :label="__('Title')" required />

            <div>
                <div class="mb-2 flex items-center justify-between">
                    <flux:label>{{ __('Body (Markdown)') }}</flux:label>
                    <div class="flex items-center gap-3">
                        <flux:text size="sm">{{ trans_choice(':count word|:count words', $words) }} · {{ max(1, (int) ceil($words / 220)) }} {{ __('min read') }}</flux:text>
                        <flux:switch wire:model.live="preview" :label="__('Preview')" />
                    </div>
                </div>
                @if ($preview)
                    <div class="min-h-96 rounded-lg border border-zinc-200 bg-[#d8dad1] p-6 text-[#141414] dark:border-zinc-700">
                        <div class="file-prose">{!! $html !!}</div>
                    </div>
                @else
                    <flux:textarea wire:model.live.debounce.1000ms="body" rows="24" class="font-mono text-sm" :placeholder="__('## Headings, **bold**, [links](https://example.com), - lists, ```code```')" />
                @endif
                <flux:error name="body" />
            </div>
        </div>

        <div class="flex flex-col gap-6">
            <flux:input wire:model="published_at" type="datetime-local" :label="__('Publish date')" :description="__('Empty = draft. A future date schedules it.')" />
            <flux:input wire:model="slug" :label="__('Slug')" :description="__('The address: /blog/your-slug')" />
            <flux:input wire:model="tags" :label="__('Tags')" :description="__('Comma separated, e.g. laravel, gym')" />
            <flux:textarea wire:model="excerpt" :label="__('Excerpt')" rows="3" :description="__('Shown on cards and in link previews. Defaults to the start of the post.')" />
            <flux:input wire:model="cover_url" type="url" :label="__('Cover image URL')" placeholder="https://" />
        </div>
    </form>
</div>
