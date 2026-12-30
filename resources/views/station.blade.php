@php
    $temperature = $latest?->temperature;
    $meters = $latest?->meters() ?? [];
@endphp

<x-layouts.site :title="__('Field station')" :description="__('The small computer this site runs on, and how it is doing.')">
    <x-glass-panel class="w-full max-w-6xl p-6 md:p-10">
        <x-file-header
            number="13"
            :title="__('Field station')"
            :subtitle="__('The small computer this site runs on, and how it is doing.')"
            :stats="array_filter([
                __('Temperature') => $temperature !== null ? $temperature.' °C' : null,
                __('Running for') => $latest?->up_since?->diffForHumans(syntax: true),
                __('Site updated') => $updatedAt?->format('j M'),
            ])"
        />

        @if (! $latest)
            <x-empty-state :title="__('No readings yet.')" :body="__('The first one arrives within a few minutes.')" />
        @else
            <p class="flex flex-wrap items-center gap-x-4 gap-y-2 border border-ink/10 bg-sand p-5 font-mono text-sm text-ink md:p-6">
                <x-bear class="h-10 w-auto {{ $latest->isStale() ? 'opacity-40 grayscale' : '' }}" alt="" />
                <span>{{ $latest->mood() }}</span>
                <span class="text-[10px] uppercase tracking-[0.2em] text-ink/50 sm:ml-auto">{{ __('Last reading :time UTC', ['time' => $latest->created_at->isToday() ? $latest->created_at->format('H:i') : $latest->created_at->format('j M, H:i')]) }}</span>
            </p>

            @if ($temperatures->contains(fn (array $point) => $point['value'] !== null))
                <x-temperature-chart :points="$temperatures" class="mt-10" />
            @endif

            <div class="mt-12 grid gap-10 md:grid-cols-2">
                @if ($meters)
                    <section class="font-mono">
                        <h2 class="mb-4 text-sm uppercase tracking-wider text-ink">{{ __('Workload') }}</h2>
                        <dl class="space-y-5">
                            @foreach ($meters as $label => $value)
                                <x-meter :label="$label" :value="$value" :full="$value >= 85" />
                            @endforeach
                        </dl>
                    </section>
                @endif

                @if ($syncs->isNotEmpty())
                    <section class="font-mono">
                        <div class="mb-4 flex items-baseline justify-between gap-4">
                            <h2 class="text-sm uppercase tracking-wider text-ink">{{ __('Supply lines') }}</h2>
                            <span class="text-[10px] uppercase tracking-wider text-ink/60">{{ __('Last heard from') }}</span>
                        </div>
                        <dl class="divide-y divide-dashed divide-ink/15 border-y border-ink/15 text-xs">
                            @foreach ($syncs as $label => $at)
                                <div class="flex items-baseline justify-between gap-4 py-2.5">
                                    <dt class="text-ink">{{ $label }}</dt>
                                    <dd class="text-ink/60">{{ $at->diffForHumans() }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif
            </div>
        @endif
    </x-glass-panel>
</x-layouts.site>
