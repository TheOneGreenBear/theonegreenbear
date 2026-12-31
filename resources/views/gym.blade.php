<x-layouts.site :title="__('Gym')" :description="__('Training log: sessions, lifts and personal bests.')" :page="$workouts->currentPage()">
    <x-glass-panel class="w-full max-w-6xl p-6 md:p-10">
        <x-file-header
            number="05"
            :title="__('Gym')"
            :subtitle="__('Training log: sessions, lifts and personal bests.')"
            :stats="$total ? [
                __('Sessions') => number_format($total),
                __('This month') => $thisMonth,
                __('Week streak') => $streak,
                __('Hours') => number_format($totalMinutes / 60),
            ] : []"
        />

        @if (! $total)
            <x-empty-state :title="__('No sessions logged yet.')" :body="__('Workouts will show up here once they\'re logged.')" />
        @else
            <div class="grid gap-10 lg:grid-cols-[1fr_22rem]">
                <div class="min-w-0">
                    <!-- Consistency: sessions per week over the last twelve weeks. -->
                    <section aria-labelledby="consistency-heading">
                        <h2 id="consistency-heading" class="mb-4 font-mono text-sm uppercase tracking-wider text-ink">{{ __('Last 12 weeks') }}</h2>
                        <div class="flex h-28 items-end gap-1.5 border-b border-ink/20 pb-px" role="img"
                             aria-label="{{ __('Sessions per week: :list', ['list' => $weeks->pluck('count')->implode(', ')]) }}">
                            @foreach ($weeks as $week)
                                <div class="group relative flex h-full flex-1 flex-col justify-end">
                                    <span class="block w-full {{ $week['count'] ? ($loop->last ? 'bg-azuki' : 'bg-ink') : 'bg-ink/10' }}"
                                          style="height: {{ $week['count'] ? max(8, $week['count'] / $maxPerWeek * 100) : 4 }}%"></span>
                                    <span class="pointer-events-none absolute -top-6 left-1/2 hidden -translate-x-1/2 whitespace-nowrap bg-ink px-1.5 py-0.5 font-mono text-[10px] text-paper group-hover:block">
                                        {{ $week['count'] }} &middot; {{ $week['start']->format('j M') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-2 flex justify-between font-mono text-[10px] uppercase tracking-wider text-ink/40">
                            <span>{{ $weeks->first()['start']->format('j M') }}</span>
                            <span>{{ __('This week') }}</span>
                        </div>
                    </section>

                    <!-- Goals: a weight to lift one day, and how far along it is. -->
                    @if ($goals->isNotEmpty())
                        <section aria-labelledby="goals-heading" class="mt-12">
                            <h2 id="goals-heading" class="mb-4 font-mono text-sm uppercase tracking-wider text-ink">{{ __('Goals') }}</h2>
                            <ul class="grid gap-3 sm:grid-cols-2">
                                @foreach ($goals as $standing)
                                    <x-gym-goal :$standing />
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    <!-- Progress: best lift over time for the most-trained exercises. -->
                    @if ($progress->isNotEmpty())
                        <section aria-labelledby="progress-heading" class="mt-12">
                            <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
                                <h2 id="progress-heading" class="font-mono text-sm uppercase tracking-wider text-ink">{{ __('Progress') }}</h2>
                                <p class="flex items-center gap-3 font-mono text-[10px] uppercase tracking-wider text-ink/50">
                                    <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-ink/40" aria-hidden="true"></span>{{ __('Session best') }}</span>
                                    <span class="flex items-center gap-1.5"><span class="size-2 rotate-45 bg-azuki" aria-hidden="true"></span>{{ __('New record') }}</span>
                                </p>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach ($progress as $lift)
                                    <x-lift-chart :lift="$lift" />
                                @endforeach
                            </div>
                        </section>
                    @endif

                    <!-- Log -->
                    <section aria-labelledby="log-heading" class="mt-12">
                        <h2 id="log-heading" class="mb-4 font-mono text-sm uppercase tracking-wider text-ink">{{ __('Training log') }}</h2>

                        <ol class="space-y-4">
                            @foreach ($workouts as $workout)
                                <li class="border border-ink/10 bg-sand p-4 font-mono">
                                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                                        <div class="flex items-baseline gap-3">
                                            <time datetime="{{ $workout->performed_on->toDateString() }}" class="text-[10px] uppercase tracking-[0.2em] text-ink/50">{{ $workout->performed_on->format('D j M') }}</time>
                                            <h3 class="text-sm text-ink">{{ $workout->title }}</h3>
                                        </div>
                                        <div class="flex items-center gap-2 text-[10px] uppercase tracking-wider">
                                            <span class="bg-ink px-1.5 py-0.5 text-paper">{{ $workout->focusLabel() }}</span>
                                            @if ($workout->duration_minutes)
                                                <span class="text-ink/50">{{ $workout->duration_minutes }} {{ __('min') }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($workout->sets->isNotEmpty())
                                        <table class="mt-3 w-full text-xs">
                                            <thead class="sr-only">
                                                <tr><th>{{ __('Exercise') }}</th><th>{{ __('Sets x reps or time') }}</th><th>{{ __('Weight or distance') }}</th></tr>
                                            </thead>
                                            <tbody class="divide-y divide-dashed divide-ink/10">
                                                @foreach ($workout->sets as $set)
                                                    <tr>
                                                        <td class="py-1.5 pr-2 text-ink/80">{{ $set->exercise }}</td>
                                                        @if ($set->isCardio())
                                                            <td class="py-1.5 pr-2 text-right text-ink/60">{{ $set->duration_minutes ? $set->duration_minutes.' '.__('min') : '' }}</td>
                                                            <td class="w-20 py-1.5 text-right text-ink">{{ $set->distance_km ? \App\Models\WorkoutSet::trimNumber($set->distance_km).' km' : __('Cardio') }}</td>
                                                        @else
                                                            <td class="py-1.5 pr-2 text-right text-ink/60">{{ $set->sets }} &times; {{ $set->reps }}</td>
                                                            <td class="w-20 py-1.5 text-right text-ink">{{ $set->weight_kg > 0 ? \App\Models\WorkoutSet::trimNumber($set->weight_kg).' kg' : __('BW') }}</td>
                                                        @endif
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                        @if ($workout->volumeKg() > 0 || $workout->cardioSummary())
                                            <p class="mt-2 text-right text-[10px] uppercase tracking-wider text-ink/40">
                                                {{ collect([
                                                    $workout->volumeKg() > 0 ? __('Volume').' '.number_format($workout->volumeKg()).' kg' : null,
                                                    $workout->cardioSummary() ? __('Cardio').' '.$workout->cardioSummary() : null,
                                                ])->filter()->implode(' · ') }}
                                            </p>
                                        @endif
                                    @endif

                                    @if ($workout->notes)
                                        <p class="mt-3 border-l-2 border-azuki/50 pl-3 text-xs leading-relaxed text-ink/60">{{ $workout->notes }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>

                        <div class="mt-6">{{ $workouts->links('partials.pagination') }}</div>
                    </section>
                </div>

                <!-- Personal bests -->
                <aside aria-labelledby="pb-heading">
                    <h2 id="pb-heading" class="mb-4 font-mono text-sm uppercase tracking-wider text-ink">{{ __('Personal bests') }}</h2>

                    @if ($personalBests->isEmpty())
                        <p class="font-mono text-xs text-ink/50">{{ __('No weighted lifts logged yet.') }}</p>
                    @else
                        <ol class="space-y-2">
                            @foreach ($personalBests as $best)
                                <li class="relative flex items-center gap-3 border border-ink/10 p-3 font-mono">
                                    <span class="w-6 text-[10px] text-ink/40">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm text-ink">{{ $best->exercise }}</p>
                                        <p class="text-[10px] uppercase tracking-wider text-ink/50">{{ $best->reps }} {{ trans_choice('rep|reps', $best->reps) }} &middot; {{ $best->workout->performed_on->format('j M Y') }}</p>
                                    </div>
                                    <span class="font-display text-2xl leading-none text-ink">{{ rtrim(rtrim(number_format($best->weight_kg, 2), '0'), '.') }}<span class="font-mono text-[10px] text-ink/50"> kg</span></span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </aside>
            </div>
        @endif
    </x-glass-panel>
</x-layouts.site>
