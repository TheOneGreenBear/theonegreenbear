@props([
    // How many there were each week, oldest first: date of the Monday => number.
    'weeks',
])

@php
    $most = max(1, $weeks->max());
@endphp

{{-- A column a week, this week in the accent colour. Pointing at a column says which week and how many;
     each one reaches the full height for that, however short its bar is. --}}
<div {{ $attributes->merge(['class' => 'flex h-10 gap-[2px]']) }} role="img" aria-label="{{ __('Each week, up to this one: :numbers', ['numbers' => $weeks->implode(', ')]) }}">
    @foreach ($weeks as $monday => $count)
        <span class="group/bar relative flex h-full flex-1 items-end">
            <span class="w-full {{ $loop->last ? 'bg-azuki' : 'bg-ink/50 group-hover/bar:bg-ink' }}" style="height: {{ $count ? max(8, round($count / $most * 100)) : 0 }}%"></span>
            <span class="absolute inset-x-0 bottom-0 h-px {{ $loop->last ? 'bg-azuki' : 'bg-ink/50' }}"></span>
            <span class="pointer-events-none absolute bottom-full z-10 mb-1 whitespace-nowrap bg-ink px-1.5 py-0.5 font-mono text-[10px] text-paper opacity-0 group-hover/bar:opacity-100 {{ $loop->iteration <= $loop->count / 2 ? 'left-0' : 'right-0' }}">{{ $count }} &middot; {{ __('week of :date', ['date' => \Illuminate\Support\Carbon::parse($monday)->format('j M')]) }}</span>
        </span>
    @endforeach
</div>
