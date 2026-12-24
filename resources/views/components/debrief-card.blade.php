@props([
    'number',
    'title',
    'href' => null,
    // The headline: a figure and what it counts.
    'figure',
    'unit',
    // A short list underneath: rows of [label, value, link].
    'listTitle' => null,
    'list' => [],
])

{{-- One source's year: a numbered label, a headline figure, a line of context and a short "best of" list. --}}
<section {{ $attributes->merge(['class' => 'flex flex-col border border-ink/10 bg-sand p-5 font-mono md:p-6']) }}>
    <h2 class="flex items-center gap-3 text-[10px] uppercase tracking-[0.3em] text-ink/70">
        <span class="bg-ink px-1.5 py-0.5 text-paper">{{ $number }}</span>
        @if ($href)
            <a href="{{ $href }}" class="hover:text-azuki">{{ $title }} &rarr;</a>
        @else
            {{ $title }}
        @endif
    </h2>

    <p class="mt-5 flex flex-wrap items-baseline gap-x-3 gap-y-1">
        {{-- Names get a smaller size than numbers, so long ones fit. --}}
        <span class="min-w-0 font-display leading-none text-ink [overflow-wrap:break-word] {{ mb_strlen($figure) > 7 ? 'text-3xl' : 'text-5xl' }}">{{ $figure }}</span>
        <span class="text-xs uppercase tracking-[0.2em] text-ink/60">{{ $unit }}</span>
    </p>

    @if ($slot->isNotEmpty())
        <p class="mt-4 text-xs leading-relaxed text-ink/70">{{ $slot }}</p>
    @endif

    @if (count($list) > 0)
        <h3 class="mt-6 text-[10px] uppercase tracking-[0.2em] text-ink/50">{{ $listTitle }}</h3>
        <ol class="mt-2 divide-y divide-dashed divide-ink/15 border-t border-ink/15 text-xs">
            @foreach ($list as $row)
                @php([$label, $value, $link] = $row + [null, null, null])
                <li class="flex items-baseline justify-between gap-4 py-2">
                    @if ($link)
                        <a href="{{ $link }}" class="min-w-0 truncate text-ink hover:text-azuki">{{ $label }}</a>
                    @else
                        <span class="min-w-0 truncate text-ink">{{ $label }}</span>
                    @endif
                    @if ($value !== null)
                        <span class="shrink-0 text-ink/60">{{ $value }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
</section>
