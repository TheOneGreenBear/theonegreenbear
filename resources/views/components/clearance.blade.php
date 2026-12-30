@props(['clearance', 'canShred' => false])

@php
    $entries = $clearance->entries();
    $onFile = $entries->whereNotNull('since')->count();
@endphp

{{-- How far the bear trusts a visitor (App\Services\Clearance), on their own file only. What is still
     classified is a black bar, and the text behind it never reaches the page. Styles are under
     "Clearance" in app.css. --}}
<section id="clearance" aria-labelledby="clearance-heading" {{ $attributes->merge(['class' => 'scroll-mt-24 font-mono']) }}>
    <h2 id="clearance-heading" class="mb-4 text-sm uppercase tracking-wider text-ink">{{ __('Clearance') }}</h2>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="flex flex-wrap items-center gap-5 border border-ink/10 bg-sand p-5 sm:flex-nowrap sm:gap-7">
            <p class="clearance-stamp shrink-0 text-center uppercase">
                <span class="block text-[9px] tracking-[0.3em]">{{ __('Level') }}</span>
                <span class="block font-display text-5xl leading-none">{{ $clearance->level }}</span>
            </p>
            <div class="min-w-0">
                <p class="font-display text-2xl uppercase leading-tight text-ink">{{ __($clearance->name()) }}</p>
                <p class="mt-2 text-xs leading-relaxed text-ink/70">{{ __($clearance->aboutYou()) }}</p>
                @if ($more = $clearance->untilNext())
                    <p class="mt-3 text-[10px] uppercase tracking-[0.2em] text-ink/60">{{ trans_choice(':count more entry for level :level|:count more entries for level :level', $more, ['level' => $clearance->level + 1]) }}</p>
                @endif
            </div>
        </div>

        <div class="border border-ink/10 bg-sand p-5">
            <h3 class="mb-3 text-[10px] uppercase tracking-[0.3em] text-ink/60">{{ __('In return: the file on the bear') }}</h3>
            <ol class="space-y-2 text-xs leading-relaxed text-ink/80">
                @foreach ($clearance->aboutTheBear() as $level => $line)
                    <li class="flex gap-3">
                        <span class="text-ink/40" aria-hidden="true">{{ $level }}</span>
                        @if ($line)
                            <span>{{ __($line) }}</span>
                        @else
                            <span class="redacted mt-1 w-full max-w-64"></span>
                            <span class="sr-only">{{ __('Classified until level :level.', ['level' => $level]) }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    </div>

    <h3 class="mt-8 mb-3 text-[10px] uppercase tracking-[0.3em] text-ink/60">{{ __(':count of :total entries on file', ['count' => $onFile, 'total' => $entries->count()]) }}</h3>
    <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($entries as $entry)
            @if ($entry['since'])
                <li class="border border-ink/10 bg-sand p-4">
                    <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink">
                        <span @class(['declassified' => $entry['isNew']])>{{ __($entry['name']) }}</span>
                        @if ($entry['isNew'])
                            <span class="bg-azuki px-1.5 py-0.5 text-[9px] uppercase tracking-[0.2em] text-paper">{{ __('New') }}</span>
                        @endif
                    </p>
                    <p class="mt-2 text-xs leading-relaxed text-ink/70">{{ __($entry['text']) }}</p>
                    <p class="mt-3 text-[10px] uppercase tracking-wider text-ink/50">{{ __('Since :date', ['date' => $entry['since']->format('j M Y')]) }}</p>
                </li>
            @else
                <li class="border border-dashed border-ink/20 p-4">
                    <p class="py-0.5"><span class="redacted w-32"></span><span class="sr-only">{{ __('Classified') }}</span></p>
                    <p class="mt-2 text-xs leading-relaxed text-ink/60">{{ __($entry['clue']) }}</p>
                </li>
            @endif
        @endforeach
    </ul>

    <div class="mt-4 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2 text-[11px] leading-relaxed text-ink/60">
        <p>{{ __('Worked out from what is on your file right now: take something away and its entry goes too. Nobody else gets to see your clearance.') }}</p>
        @if ($canShred)
            <form method="POST" action="{{ route('discoveries.destroy') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="cursor-pointer underline underline-offset-4 hover:text-azuki">{{ __('Shred what I found') }}</button>
            </form>
        @endif
    </div>
</section>
