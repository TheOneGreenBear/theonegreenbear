@props([
    'year',
    // What's on file for each day: 'Y-m-d' => events (see App\Services\ActivityFeed::between).
    'days',
    // The day to start on.
    'selected' => null,
])

@php
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Collection;

    // Every day of the year as a small square, darker with more on file. Weeks run down and months
    // across; the two halves sit side by side on a wide screen and stack on a phone, so the squares
    // stay big enough. Drawn on the server; resources/js/YearCalendar.js adds the scrubber and the
    // line that spells out the chosen day, which it reads from the table underneath.
    $halves = collect([[1, 6], [7, 12]])->map(function (array $months) use ($year) {
        $first = Carbon::create($year, $months[0]);
        $last = Carbon::create($year, $months[1])->endOfMonth()->startOfDay();
        $column = fn (Carbon $day) => intdiv($first->dayOfWeekIso - 1 + (int) $first->diffInDays($day), 7) + 1;

        return [
            'first' => $first,
            'last' => $last,
            'months' => collect(range(...$months))->mapWithKeys(fn (int $month) => [Carbon::create($year, $month)->format('M') => $column(Carbon::create($year, $month))]),
            'columns' => $column($last),
        ];
    });
    // The same number of weeks in both halves, so their squares are the same size.
    $columns = 'grid-template-columns: repeat('.$halves->max('columns').', minmax(0, 1fr))';

    $shades = ['bg-ink/8', 'bg-heat-1', 'bg-heat-2', 'bg-heat-3', 'bg-heat-4'];
    $level = fn (Carbon $day) => min(4, count($days->get($day->toDateString(), [])));
    $describe = fn (Collection $events) => $events->map(fn (array $event) => trim($event['verb'].' '.$event['title'].($event['detail'] ? " ({$event['detail']})" : '')))->implode(' · ');
    $selected ??= Carbon::create($year);
@endphp

<figure data-year-calendar data-year="{{ $year }}" {{ $attributes }}>
    <figcaption class="mb-4 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2">
        <h2 class="font-mono text-sm uppercase tracking-wider text-ink">{{ __('Every day on file') }}</h2>
        <p class="flex flex-wrap items-center gap-x-3 gap-y-1 font-mono text-[10px] uppercase tracking-wider text-ink/60">
            <span>{{ __('Entries a day') }}</span>
            @foreach ($shades as $entries => $shade)
                <span class="flex items-center gap-1.5"><span class="size-2.5 {{ $shade }}" aria-hidden="true"></span>{{ $entries }}{{ $loop->last ? '+' : '' }}</span>
            @endforeach
        </p>
    </figcaption>

    <div class="grid gap-x-8 gap-y-6 lg:grid-cols-2" role="img" aria-label="{{ __(':active of the :total days of :year have something on file.', ['active' => $days->count(), 'total' => Carbon::create($year)->daysInYear, 'year' => $year]) }}">
        @foreach ($halves as $half)
            <div class="grid grid-cols-[0.75rem_minmax(0,1fr)] gap-x-2 gap-y-1.5 font-mono text-[9px] uppercase leading-none text-ink/50">
                <span></span>
                <div class="grid gap-[2px]" style="{{ $columns }}">
                    @foreach ($half['months'] as $month => $column)
                        <span class="row-start-1 whitespace-nowrap" style="grid-column: {{ $column }}">{{ $month }}</span>
                    @endforeach
                </div>
                <div class="grid grid-rows-7 items-center gap-[2px]">
                    @foreach (['M', '', 'W', '', 'F', '', 'S'] as $weekday)
                        <span>{{ $weekday }}</span>
                    @endforeach
                </div>
                <div data-days class="grid grid-flow-col grid-rows-7 gap-[2px]" style="{{ $columns }}">
                    @for ($day = $half['first']->copy(); $day->lte($half['last']); $day->addDay())
                        <span class="aspect-square {{ $day->isFuture() ? 'border border-ink/15' : $shades[$level($day)] }}" @if ($day->equalTo($half['first'])) style="grid-row: {{ $day->dayOfWeekIso }}" @endif></span>
                    @endfor
                </div>
            </div>
        @endforeach
    </div>

    {{-- Shown by YearCalendar.js. A slider works with a finger, a mouse and the arrow keys alike. --}}
    <div data-scrubber hidden class="mt-5">
        <input type="range" min="1" max="{{ Carbon::create($year)->daysInYear }}" value="{{ $selected->dayOfYear }}" aria-label="{{ __('Day of the year') }}" class="scrubber">
        <p data-readout class="mt-3 min-h-16 font-mono text-xs leading-relaxed text-ink/80 sm:min-h-11" aria-hidden="true">
            <span data-date class="mr-2 inline-block bg-ink px-1.5 py-0.5 text-[10px] uppercase tracking-[0.2em] text-paper"></span><span data-entries></span>
        </p>
    </div>

    <details class="mt-2 font-mono text-[10px] uppercase tracking-wider text-ink/50">
        <summary class="cursor-pointer hover:text-ink">{{ __('Data') }}</summary>
        <table class="mt-2 w-full normal-case tracking-normal">
            <thead>
                <tr class="text-left"><th class="w-24 py-1 font-normal">{{ __('Day') }}</th><th class="py-1 font-normal">{{ __('On file') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-dashed divide-ink/10 text-ink/80">
                @foreach ($days as $date => $events)
                    <tr data-date="{{ $date }}">
                        <td class="py-1 align-top">{{ Carbon::parse($date)->format('D j M') }}</td>
                        <td class="py-1">{{ $describe($events) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </details>
</figure>
