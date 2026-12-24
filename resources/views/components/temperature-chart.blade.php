@props([
    // Evenly spaced averages, oldest first: ['at' => Carbon, 'value' => ?float].
    'points',
])

@php
    // A line over the last day, drawn on the server. The line is stretched to fit its box, so the
    // labels are ordinary text on top of it and stay the same size on a phone. Each point is a full
    // height column: pointing anywhere in it shows that moment, without any JavaScript.
    $known = $points->pluck('value')->filter(fn (?float $value) => $value !== null);

    // The scale runs between multiples of 5, an even number of them apart, so the middle line is one too.
    $low = floor(($known->min() - 1) / 5) * 5;
    $high = ceil(($known->max() + 1) / 5) * 5;
    $high += ($high - $low) % 10;

    $count = $points->count();
    $x = fn (int $i) => round(($i + 0.5) / $count * 100, 2);
    $y = fn (float $value) => round(($high - $value) / ($high - $low) * 100, 2);

    // One stroke per unbroken run of readings, so a power cut shows as a gap and not as a straight line.
    $runs = $points->map(fn (array $point, int $i) => $point + ['i' => $i])
        ->chunkWhile(fn (array $point, int $key, $chunk) => ($point['value'] === null) === ($chunk->last()['value'] === null))
        ->filter(fn ($run) => $run->first()['value'] !== null)
        ->map(fn ($run) => $run->values());
    $line = fn ($run) => $run->map(fn (array $point) => $x($point['i']).' '.$y($point['value']))->implode(' L');
@endphp

<figure {{ $attributes->merge(['class' => 'font-mono']) }}>
    <figcaption class="mb-6 flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="text-sm uppercase tracking-wider text-ink">{{ __('Temperature, last 24 hours') }}</h2>
        <p class="text-[10px] uppercase tracking-wider text-ink/60">{{ __(':low to :high °C, half-hour averages, times in UTC', ['low' => $known->min(), 'high' => $known->max()]) }}</p>
    </figcaption>

    <div class="grid grid-cols-[2.25rem_minmax(0,1fr)] text-[10px] text-ink/60">
        <div class="relative h-48" aria-hidden="true">
            @foreach ([$high, ($high + $low) / 2, $low] as $i => $tick)
                <span class="absolute -translate-y-1/2" style="top: {{ $i * 50 }}%">{{ (int) $tick }}&deg;</span>
            @endforeach
        </div>

        <div class="relative h-48" role="img" aria-label="{{ __('The temperature went between :low and :high degrees over the last 24 hours.', ['low' => $known->min(), 'high' => $known->max()]) }}">
            @foreach ([0, 50, 100] as $top)
                <span class="absolute inset-x-0 h-px bg-ink/12" style="top: {{ $top }}%"></span>
            @endforeach

            <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 size-full overflow-visible">
                @foreach ($runs as $run)
                    {{-- A run of one point still gets a dot, as the line ends are round. --}}
                    <path d="M{{ $line($run) }}{{ $run->count() === 1 ? ' h0.01' : '' }}" fill="none" class="stroke-azuki" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                @endforeach
            </svg>

            <div class="absolute inset-0 flex">
                @foreach ($points as $i => $point)
                    <span class="group relative h-full flex-1">
                        @if ($point['value'] !== null)
                            <span class="pointer-events-none absolute inset-y-0 left-1/2 w-px bg-ink/40 opacity-0 group-hover:opacity-100"></span>
                            <span class="pointer-events-none absolute left-1/2 size-2.5 -translate-1/2 rounded-full bg-azuki opacity-0 ring-2 ring-paper group-hover:opacity-100" style="top: {{ $y($point['value']) }}%"></span>
                            <span class="pointer-events-none absolute -top-5 z-10 whitespace-nowrap bg-ink px-1.5 py-0.5 text-paper opacity-0 group-hover:opacity-100 {{ $i < $count / 6 ? 'left-0' : ($i > $count * 5 / 6 ? 'right-0' : 'left-1/2 -translate-x-1/2') }}"><strong class="font-semibold">{{ $point['value'] }} °C</strong> {{ $point['at']->format('H:i') }}</span>
                        @endif
                    </span>
                @endforeach
            </div>
        </div>

        <span></span>
        <div class="relative mt-2 h-4" aria-hidden="true">
            <span class="absolute left-0">{{ $points[0]['at']->format('H:i') }}</span>
            @foreach ([0.25, 0.5, 0.75] as $share)
                <span class="absolute -translate-x-1/2" style="left: {{ $x((int) ($count * $share)) }}%">{{ $points[(int) ($count * $share)]['at']->format('H:i') }}</span>
            @endforeach
            <span class="absolute right-0">{{ __('now') }}</span>
        </div>
    </div>

    <details class="mt-3 text-[10px] uppercase tracking-wider text-ink/50">
        <summary class="cursor-pointer hover:text-ink">{{ __('Data') }}</summary>
        <table class="mt-2 w-full max-w-xs normal-case tracking-normal tabular-nums">
            <thead>
                <tr class="text-left"><th class="py-1 font-normal">{{ __('From (UTC)') }}</th><th class="py-1 text-right font-normal">{{ __('Average') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-dashed divide-ink/10 text-ink/80">
                @foreach ($points->reverse() as $point)
                    <tr>
                        <td class="py-1">{{ $point['at']->format('D H:i') }}</td>
                        <td class="py-1 text-right">{{ $point['value'] === null ? __('no readings') : $point['value'].' °C' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </details>
</figure>
