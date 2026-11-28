@props(['post', 'index' => 0, 'large' => false])

<article style="--i: {{ min($index, 15) }}" class="card-lift group relative flex flex-col overflow-hidden rounded-md border border-ink/10 bg-sand {{ $large ? 'md:col-span-2 lg:col-span-2' : '' }}">
    @if ($post->cover_url)
        <span class="dither block {{ $large ? 'aspect-[21/9]' : 'aspect-[16/9]' }} w-full bg-sand-dark">
            <img src="{{ $post->cover_url }}" alt="" loading="lazy" class="h-full w-full object-cover" onerror="this.style.visibility='hidden'">
        </span>
    @endif

    <div class="flex flex-1 flex-col gap-3 p-5 font-mono">
        <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[10px] uppercase tracking-[0.2em] text-ink/50">
            <time datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->format('j M Y') }}</time>
            <span>{{ $post->readingMinutes() }} {{ __('min read') }}</span>
            @if ($post->comments_count ?? 0)
                <span>{{ trans_choice(':count comment|:count comments', $post->comments_count) }}</span>
            @endif
        </p>

        <h2 class="{{ $large ? 'font-display text-3xl uppercase leading-none md:text-4xl' : 'text-base' }} text-ink">
            {{-- The stretched link makes the whole card clickable. --}}
            <a href="{{ route('blog.show', $post) }}" class="after:absolute after:inset-0 group-hover:text-azuki">{{ $post->title }}</a>
        </h2>

        <p class="text-xs leading-relaxed text-ink/70 {{ $large ? '' : 'line-clamp-3' }}">{{ $post->summary() }}</p>

        @if ($post->tags->isNotEmpty())
            <ul class="relative z-10 mt-auto flex flex-wrap gap-1.5 pt-2">
                @foreach ($post->tags as $tag)
                    <li><a href="{{ route('blog.tag', $tag) }}" class="rounded-full bg-azuki/10 px-2 py-0.5 text-[10px] text-azuki hover:bg-azuki hover:text-paper">{{ $tag->name }}</a></li>
                @endforeach
            </ul>
        @endif
    </div>
</article>
