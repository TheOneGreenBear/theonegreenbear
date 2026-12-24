<x-layouts.site :title="$post->title" :description="$post->summary()" :image="$post->cover_url" type="article">
    @push('head')
        <link rel="alternate" type="application/rss+xml" title="{{ config('app.name') }}" href="{{ route('feed') }}">
        @if ($post->isPublished())
            <meta property="article:published_time" content="{{ $post->published_at->toIso8601String() }}">
            <script type="application/ld+json">{{ $post->structuredData() }}</script>
        @endif
    @endpush

    @push('under-nav')
        <div class="reading-progress" aria-hidden="true"></div>
    @endpush

    <x-glass-panel class="w-full max-w-4xl p-6 md:p-10">
        @unless ($post->isPublished())
            <p class="mb-6 border border-dashed border-azuki bg-azuki/10 px-4 py-3 font-mono text-xs uppercase tracking-[0.2em] text-azuki">
                {{ $post->status() === 'scheduled' ? __('Preview: scheduled for :date', ['date' => $post->published_at->format('j M Y, H:i')]) : __('Preview: draft, not published') }}
            </p>
        @endunless

        <a href="{{ route('blog.index') }}" class="mb-6 inline-block font-mono text-[10px] uppercase tracking-[0.25em] text-ink/60 transition hover:text-azuki">&larr; {{ __('All posts') }}</a>

        <x-file-header
            number="07"
            :title="$post->title"
            :subtitle="$post->published_at ? $post->published_at->format('j F Y').' · '.$post->readingMinutes().' '.__('min read') : null"
            class="[&_h1]:text-3xl md:[&_h1]:text-5xl"
        />

        @if ($post->cover_url)
            <span class="dither mb-10 block aspect-[21/9] w-full border border-ink/10 bg-sand-dark">
                <img src="{{ $post->cover_url }}" alt="" class="h-full w-full object-cover">
            </span>
        @endif

        @if (count($article->headings) >= 3)
            <nav aria-labelledby="contents-heading" class="mb-10 border border-ink/15 bg-sand/60 p-5 font-mono md:p-6">
                <h2 id="contents-heading" class="text-[10px] uppercase tracking-[0.3em] text-ink/60">{{ __('Contents') }}</h2>
                <ol class="mt-4 space-y-2 text-xs">
                    @foreach ($article->headings as $heading)
                        <li class="{{ $heading['level'] === 3 ? 'pl-9' : '' }}">
                            <a href="#{{ $heading['id'] }}" class="group flex gap-3 text-ink/80 transition hover:text-azuki">
                                <span class="w-6 shrink-0 text-ink/40 group-hover:text-azuki" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <span>{{ $heading['title'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

        <article class="file-prose" data-article>
            {{ $article->html }}
        </article>

        <div class="mt-12 flex flex-wrap items-center justify-between gap-4 border-y border-ink/15 py-5">
            @if ($post->tags->isNotEmpty())
                <ul class="flex flex-wrap gap-1.5 font-mono">
                    @foreach ($post->tags as $tag)
                        <li><a href="{{ route('blog.tag', $tag) }}" class="rounded-full bg-azuki/10 px-2 py-0.5 text-[10px] text-azuki hover:bg-azuki hover:text-paper">{{ $tag->name }}</a></li>
                    @endforeach
                </ul>
            @else
                <span></span>
            @endif

            @if ($post->isPublished())
                <div class="flex flex-wrap items-center gap-3">
                    <livewire:reactions :item="$post" />
                    <livewire:favourite-button :item="$post" />
                </div>
            @endif
        </div>

        @if ($related->isNotEmpty())
            <section class="mt-12" aria-labelledby="related-heading">
                <h2 id="related-heading" class="mb-4 font-mono text-[10px] uppercase tracking-[0.3em] text-ink/60">{{ __('Related files') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($related as $other)
                        <x-post-card :post="$other" :index="$loop->index" />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($newer || $older)
            <nav class="mt-8 grid gap-4 font-mono sm:grid-cols-2" aria-label="{{ __('More posts') }}">
                @if ($older)
                    <a href="{{ route('blog.show', $older) }}" class="group border border-ink/15 p-4 transition hover:border-azuki">
                        <span class="text-[10px] uppercase tracking-[0.25em] text-ink/50">&larr; {{ __('Older') }}</span>
                        <span class="mt-1 block text-sm text-ink group-hover:text-azuki">{{ $older->title }}</span>
                    </a>
                @else
                    <span></span>
                @endif
                @if ($newer)
                    <a href="{{ route('blog.show', $newer) }}" class="group border border-ink/15 p-4 text-right transition hover:border-azuki">
                        <span class="text-[10px] uppercase tracking-[0.25em] text-ink/50">{{ __('Newer') }} &rarr;</span>
                        <span class="mt-1 block text-sm text-ink group-hover:text-azuki">{{ $newer->title }}</span>
                    </a>
                @endif
            </nav>
        @endif

        @if ($post->isPublished())
            <div class="mt-12">
                <livewire:comments :item="$post" />
            </div>
        @endif
    </x-glass-panel>
</x-layouts.site>
