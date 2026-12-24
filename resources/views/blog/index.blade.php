<x-layouts.site :title="$tag ? __('Blog: :tag', ['tag' => $tag->name]) : __('Blog')" :description="$tag ? __('Posts filed under :tag.', ['tag' => $tag->name]) : __('Notes, write-ups and the odd rant.')" :page="$posts->currentPage()">
    @push('head')
        <link rel="alternate" type="application/rss+xml" title="{{ config('app.name') }}" href="{{ route('feed') }}">
    @endpush

    <x-glass-panel class="w-full max-w-6xl p-6 md:p-10">
        <x-file-header
            number="07"
            :title="__('Blog')"
            :subtitle="$tag ? __('Filed under :tag.', ['tag' => $tag->name]) : __('Notes, write-ups and the odd rant.')"
            :stats="$total ? [__('Posts') => $total, __('Tags') => $tags->count()] : []"
        />

        @if (! $total)
            <x-empty-state :title="__('Nothing published yet.')" :body="__('The first post is on its way.')" />
        @else
            <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
                <!-- Tags -->
                <nav class="no-scrollbar flex gap-1 overflow-x-auto" aria-label="{{ __('Filter by tag') }}">
                    <a href="{{ route('blog.index') }}" @if (! $tag) aria-current="page" @endif
                       class="shrink-0 rounded-md px-3 py-2 font-mono text-xs uppercase tracking-wider transition {{ ! $tag ? 'bg-ink text-paper' : 'text-ink/70 hover:bg-ink/5 hover:text-ink' }}">{{ __('All') }}</a>
                    @foreach ($tags as $item)
                        @php($active = $tag?->is($item))
                        <a href="{{ route('blog.tag', $item) }}" @if ($active) aria-current="page" @endif
                           class="shrink-0 rounded-md px-3 py-2 font-mono text-xs uppercase tracking-wider transition {{ $active ? 'bg-ink text-paper' : 'text-ink/70 hover:bg-ink/5 hover:text-ink' }}">
                            {{ $item->name }} <span class="opacity-60">{{ $item->posts_count }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="flex items-center gap-2">
                    <form method="GET" action="{{ route('blog.index') }}" role="search" class="flex">
                        <label for="blog-search" class="sr-only">{{ __('Search posts') }}</label>
                        <input id="blog-search" type="search" name="q" value="{{ $search }}" placeholder="{{ __('Search...') }}" class="file-input w-44 py-2 text-xs">
                    </form>
                    <a href="{{ route('feed') }}" class="border border-ink/20 px-3 py-2 font-mono text-[10px] uppercase tracking-[0.2em] text-ink/70 transition hover:bg-ink hover:text-paper" title="{{ __('RSS feed') }}">RSS</a>
                </div>
            </div>

            @if ($search !== '')
                <p class="mb-6 font-mono text-xs text-ink/60">
                    {{ trans_choice(':count result for ":q"|:count results for ":q"', $posts->total(), ['q' => $search]) }}
                    &middot; <a href="{{ route('blog.index') }}" class="text-azuki underline underline-offset-4">{{ __('Clear') }}</a>
                </p>
            @endif

            @if ($posts->isEmpty())
                <x-empty-state :title="__('No posts found.')" />
            @else
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($posts as $post)
                        <x-post-card :post="$post" :index="$loop->index" :large="$loop->first && $posts->onFirstPage() && $search === '' && ! $tag" />
                    @endforeach
                </div>

                <div class="mt-10">{{ $posts->links('partials.pagination') }}</div>
            @endif
        @endif
    </x-glass-panel>
</x-layouts.site>
