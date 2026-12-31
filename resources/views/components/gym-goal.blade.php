@props([
    // One row of GymGoal::board().
    'standing',
])

@php
    $goal = $standing['goal'];
    $reached = $standing['reached_on'] !== null;
    $kg = \App\Models\WorkoutSet::trimNumber(...);
@endphp

<li {{ $attributes->merge(['class' => 'border border-ink/10 bg-sand p-4 font-mono']) }}>
    <div class="flex items-baseline justify-between gap-3">
        <h3 class="min-w-0 truncate text-sm text-ink">{{ $goal->exercise }}</h3>
        <p class="shrink-0 font-display text-2xl leading-none text-ink">{{ $kg($goal->target_kg) }}<span class="font-mono text-[10px] text-ink/70"> kg</span></p>
    </div>

    <div class="mt-4 h-2 bg-ink/12" role="meter" aria-label="{{ __(':exercise, on the way to :kg kg', ['exercise' => $goal->exercise, 'kg' => $kg($goal->target_kg)]) }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $standing['share'] }}">
        <div class="h-2 {{ $reached ? 'bg-azuki' : 'bg-ink' }}" style="width: {{ $standing['share'] }}%"></div>
    </div>

    @if ($reached)
        <p class="mt-3 text-xs text-ink"><span class="mr-2 inline-block size-2 rotate-45 bg-azuki" aria-hidden="true"></span>{{ $standing['outlook'] }}</p>
    @else
        @if ($standing['best'] !== null)
            <p class="mt-3 flex justify-between gap-3 text-xs text-ink"><span>{{ __(':kg kg now', ['kg' => $kg($standing['best'])]) }}</span><span>{{ __(':kg kg to go', ['kg' => $kg($goal->target_kg - $standing['best'])]) }}</span></p>
        @endif
        <p class="mt-1.5 text-[11px] leading-relaxed text-ink/70">{{ $standing['outlook'] }}</p>
    @endif
</li>
