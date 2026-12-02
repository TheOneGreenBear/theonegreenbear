@props(['lift'])

@php
    // One lift's progress as an inline SVG: each session's heaviest set as a dot, the best-so-far
    // as a step line, and sessions that set a new record as red diamonds. Drawn on the server so
    // it needs no JavaScript; hovering a point shows its native tooltip.
    $points = $lift['points'];
    $kg = fn (float $v) => rtrim(rtrim(number_format($v, 2), '0'), '.');

    $w = 320; $h = 132;
    $left = 34; $right = 10; $top = 10; $bottom = 20;
    $plotW = $w - $left - $right;
    $plotH = $h - $top - $bottom;

    $first = $points->first()['date'];
    $last = $points->last()['date'];
    $span = max(1, $first->diffInDays($last));

    $min = $points->min('kg');
    $max = $points->max('kg');
    $pad = max(($max - $min) * 0.15, 2.5);
    $lo = max(0, floor(($min - $pad) / 2.5) * 2.5);
    $hi = ceil(($max + $pad) / 2.5) * 2.5;

    $x = fn ($date) => round($left + $first->diffInDays($date) / $span * $plotW, 1);
    $y = fn (float $v) => round($top + ($hi - $v) / ($hi - $lo) * $plotH, 1);

    // Best-so-far step line: flat until a session beats it, then up.
    $best = 0; $path = '';
    foreach ($points as $i => $p) {
        $best = max($best, $p['kg']);
        $px = $x($p['date']);
        $py = $y($best);
        $path .= $i === 0 ? "M{$px} {$py}" : " H{$px} V{$py}";
    }

    $gain = $max - $points->first()['kg'];
    $records = $points->where('record', true)->count();
    $id = 'lift-'.Str::slug($lift['exercise']);
@endphp

<figure {{ $attributes->merge(['class' => 'border border-ink/10 bg-sand p-4 font-mono']) }} aria-labelledby="{{ $id }}-title">
    <figcaption class="flex items-baseline justify-between gap-3">
        <div class="min-w-0">
            <p id="{{ $id }}-title" class="truncate text-sm text-ink">{{ $lift['exercise'] }}</p>
            <p class="text-[10px] uppercase tracking-wider text-ink/50">
                @if ($gain > 0)
                    +{{ $kg($gain) }} kg {{ __('since :date', ['date' => $first->format('M Y')]) }}
                @else
                    {{ __('Since :date', ['date' => $first->format('M Y')]) }}
                @endif
                @if ($records)
                    &middot; {{ trans_choice(':count record|:count records', $records) }}
                @endif
            </p>
        </div>
        <span class="shrink-0 font-display text-2xl leading-none text-ink">{{ $kg($max) }}<span class="font-mono text-[10px] text-ink/50"> kg</span></span>
    </figcaption>

    <svg viewBox="0 0 {{ $w }} {{ $h }}" class="mt-3 block h-auto w-full overflow-visible" role="img"
         aria-label="{{ __(':exercise best lift rose from :from kg to :to kg between :start and :end.', [
             'exercise' => $lift['exercise'],
             'from' => $kg($points->first()['kg']),
             'to' => $kg($max),
             'start' => $first->format('j M Y'),
             'end' => $last->format('j M Y'),
         ]) }}">
        {{-- Recessive frame: top and bottom of the range, plus a faint middle line. --}}
        @foreach ([$hi, ($hi + $lo) / 2, $lo] as $tick)
            <line x1="{{ $left }}" x2="{{ $w - $right }}" y1="{{ $y($tick) }}" y2="{{ $y($tick) }}"
                  stroke="currentColor" class="text-ink/15" stroke-width="1" @unless ($loop->last) stroke-dasharray="2 3" @endunless />
            <text x="{{ $left - 6 }}" y="{{ $y($tick) + 3 }}" text-anchor="end" class="fill-ink/45 text-[9px]">{{ $kg($tick) }}</text>
        @endforeach
        <text x="{{ $left }}" y="{{ $h - 4 }}" class="fill-ink/45 text-[9px] uppercase">{{ $first->format('j M') }}</text>
        <text x="{{ $w - $right }}" y="{{ $h - 4 }}" text-anchor="end" class="fill-ink/45 text-[9px] uppercase">{{ $last->format('j M') }}</text>

        <path d="{{ $path }}" fill="none" stroke="currentColor" class="text-ink" stroke-width="2" stroke-linejoin="round" />

        @foreach ($points as $p)
            @php($px = $x($p['date']))
            @php($py = $y($p['kg']))
            <g class="group">
                <title>{{ $p['date']->format('j M Y') }} · {{ $kg($p['kg']) }} kg × {{ $p['reps'] }}{{ $p['record'] ? ' · '.__('new record') : '' }}</title>
                {{-- Bigger invisible target so the point is easy to hover. --}}
                <circle cx="{{ $px }}" cy="{{ $py }}" r="10" fill="transparent" />
                @if ($p['record'])
                    <rect x="{{ $px - 4.5 }}" y="{{ $py - 4.5 }}" width="9" height="9" transform="rotate(45 {{ $px }} {{ $py }})"
                          class="fill-azuki stroke-sand transition group-hover:fill-azuki-dark" stroke-width="2" />
                @else
                    <circle cx="{{ $px }}" cy="{{ $py }}" r="4" class="fill-ink/40 stroke-sand transition group-hover:fill-ink" stroke-width="2" />
                @endif
            </g>
        @endforeach
    </svg>

    <details class="mt-2 text-[10px] uppercase tracking-wider text-ink/50">
        <summary class="cursor-pointer hover:text-ink">{{ __('Data') }}</summary>
        <table class="mt-2 w-full normal-case tracking-normal">
            <thead>
                <tr class="text-left text-ink/50"><th class="py-1 font-normal">{{ __('Date') }}</th><th class="py-1 text-right font-normal">{{ __('Heaviest set') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-dashed divide-ink/10 text-ink/80">
                @foreach ($points as $p)
                    <tr>
                        <td class="py-1">{{ $p['date']->format('j M Y') }}</td>
                        <td class="py-1 text-right">{{ $kg($p['kg']) }} kg &times; {{ $p['reps'] }}@if ($p['record']) <span class="text-azuki">&middot; {{ __('record') }}</span>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </details>
</figure>
