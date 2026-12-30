@props([
    // The entries, newest first (App\Models\LogbookEntry).
    'entries',
    'showCosts' => false,
])

@php
    use App\Models\LogbookEntry;

    $small = 'font-mono text-[10px] uppercase tracking-[0.2em]';
    $mileage = $entries->firstWhere('mileage', '!=', null)?->mileage;
    $facts = fn (LogbookEntry $entry) => array_filter([
        __('Kind') => $entry->kindLabel(),
        __('Mileage') => $entry->mileage === null ? null : number_format($entry->mileage),
        __('Cost') => $showCosts && $entry->cost_pence !== null ? LogbookEntry::pounds($entry->cost_pence) : null,
    ], fn (?string $value) => $value !== null);
@endphp

{{-- The car's own history: a timeline, then a section per entry. Both are sections of the garage page
     like its faults and parts, so Garage.js opens them and lights up the parts in data-parts. --}}
<section data-view data-parts="{{ $entries->pluck('parts')->flatten()->unique()->implode(' ') }}" id="garage-logbook" class="font-mono text-sm leading-relaxed text-ink">
    <a href="#garage-home" class="{{ $small }} garage-live-only text-azuki underline underline-offset-4">&larr; {{ __('All faults and parts') }}</a>
    <h2 data-view-title tabindex="-1" class="mt-4 font-display text-2xl uppercase text-ink outline-none">{{ __('Logbook') }}</h2>
    <p class="mt-3 text-ink/80">{{ __('What has been done to this car. Everything that has been worked on is lit up.') }}</p>

    <dl class="mt-4 flex flex-wrap gap-x-8 gap-y-3">
        @foreach (array_filter([
            __('Entries') => $entries->count(),
            __('Last mileage') => $mileage === null ? null : number_format($mileage),
            __('Spent') => $showCosts ? LogbookEntry::pounds($entries->sum('cost_pence')) : null,
        ]) as $label => $value)
            <div>
                <dt class="{{ $small }} text-ink/60">{{ $label }}</dt>
                <dd class="mt-1 font-display text-2xl leading-none">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    @foreach ($entries->groupBy(fn (LogbookEntry $entry) => $entry->done_on->year) as $year => $group)
        <h3 class="{{ $small }} mt-6 text-ink/60">{{ $year }}</h3>
        <ol class="mt-2 divide-y divide-dashed divide-ink/15 border-y border-ink/15">
            @foreach ($group as $entry)
                <li>
                    <a href="#log-{{ $entry->id }}" class="grid grid-cols-[4rem_minmax(0,1fr)] items-baseline gap-x-3 py-2.5 transition hover:text-azuki">
                        <time datetime="{{ $entry->done_on->toDateString() }}" class="text-[11px] text-ink/60">{{ $entry->done_on->format('j M') }}</time>
                        <span class="min-w-0 break-words">{{ $entry->title }}<span class="block text-[11px] text-ink/60">{{ implode(' · ', array_filter([$entry->kindLabel(), $entry->mileage === null ? null : __(':count miles', ['count' => number_format($entry->mileage)]), $facts($entry)[__('Cost')] ?? null])) }}</span></span>
                    </a>
                </li>
            @endforeach
        </ol>
    @endforeach
</section>

@foreach ($entries as $entry)
    @php($parts = $entry->partNames())
    <section data-view data-parts="{{ implode(' ', array_keys($parts)) }}" id="log-{{ $entry->id }}" class="font-mono text-sm leading-relaxed text-ink">
        <a href="#garage-logbook" class="{{ $small }} text-azuki underline underline-offset-4">&larr; {{ __('Logbook') }}</a>
        <p class="{{ $small }} mt-4 text-ink/60"><time datetime="{{ $entry->done_on->toDateString() }}">{{ $entry->done_on->format('j F Y') }}</time></p>
        <h2 data-view-title tabindex="-1" class="mt-1 break-words font-display text-2xl leading-tight text-ink outline-none">{{ $entry->title }}</h2>

        <dl class="mt-4 flex flex-wrap gap-x-8 gap-y-3">
            @foreach ($facts($entry) as $label => $value)
                <div>
                    <dt class="{{ $small }} text-ink/60">{{ $label }}</dt>
                    <dd class="mt-1">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($entry->notes)
            <p class="mt-4 whitespace-pre-line break-words">{{ $entry->notes }}</p>
        @endif

        @if ($parts)
            <h3 class="{{ $small }} mt-6 text-ink/60">{{ __('Parts') }}</h3>
            <ul class="mt-2 divide-y divide-dashed divide-ink/15 border-y border-ink/15">
                @foreach ($parts as $key => $name)
                    <li><a href="#part-{{ $key }}" class="block py-2.5 transition hover:text-azuki">{{ $name }} &rarr;</a></li>
                @endforeach
            </ul>
        @endif

        @if ($entries->count() > 1)
            <nav aria-label="{{ __('Other entries') }}" class="mt-6 flex justify-between gap-4 text-[11px]">
                @if ($older = $entries[$loop->index + 1] ?? null) <a href="#log-{{ $older->id }}" class="text-ink/60 underline decoration-ink/30 underline-offset-4 hover:text-azuki">&larr; {{ __('Before this') }}</a> @else <span></span> @endif
                @if ($newer = $entries[$loop->index - 1] ?? null) <a href="#log-{{ $newer->id }}" class="text-ink/60 underline decoration-ink/30 underline-offset-4 hover:text-azuki">{{ __('After this') }} &rarr;</a> @endif
            </nav>
        @endif
    </section>
@endforeach
