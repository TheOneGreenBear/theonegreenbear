@php
    $urgency = [
        'stop' => [__('Stop driving'), 'bg-azuki text-paper'],
        'soon' => [__('Fix soon'), 'bg-ink text-paper'],
        'plan' => [__('Plan it in'), 'border border-ink/40 text-ink'],
    ];
    $small = 'font-mono text-[10px] uppercase tracking-[0.2em]';
    $button = $small.' border border-ink/25 px-3 py-2 text-ink transition hover:bg-ink hover:text-paper focus-visible:outline-2 focus-visible:outline-azuki';
    $chip = $small.' inline-flex cursor-pointer select-none items-center gap-2 border border-ink/25 px-2.5 py-1.5 text-ink/60 transition hover:text-ink has-checked:border-ink has-checked:bg-ink has-checked:text-paper has-focus-visible:outline-2 has-focus-visible:outline-azuki';
@endphp

<x-layouts.site :title="__('Garage')" :description="__('An interactive 3D Jaguar XF 2.2d with a fault finder: pick a symptom or fault code and see what to check, in order.')">
    <x-glass-panel class="w-full max-w-7xl p-2 md:p-6">
        <x-file-header
            number="14"
            :title="__('Garage')"
            :subtitle="__('My 2012 Jaguar XF 2.2d in 3D. Tell it what is wrong and it shows you where to look.')"
            :stats="[__('Parts') => $parts->count(), __('Faults') => $faults->count(), __('Codes') => $codes->count()]"
        />

        @if ($plate)
            <p class="-mt-4 mb-6 inline-block border-2 border-ink bg-sand px-3 py-1 font-mono text-lg font-semibold tracking-[0.15em] text-ink"><span class="sr-only">{{ __('Number plate') }}: </span>{{ $plate }}</p>
        @endif

        {{-- Behaviour in resources/js/Garage.js, styles under "Garage" in app.css. --}}
        <div data-garage class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_24rem] xl:grid-cols-[minmax(0,1fr)_27rem]">
            <div class="max-lg:contents lg:sticky lg:top-20">
                <div data-stage class="garage-stage relative h-[42svh] min-h-64 overflow-hidden border border-ink/20 max-lg:sticky max-lg:top-16 max-lg:z-20 lg:h-[56svh]" role="group" aria-label="{{ __('3D view of the car') }}">
                    <p data-stage-status class="absolute inset-0 flex items-center justify-center p-6 text-center font-mono text-xs text-ink/60" role="status">
                        <noscript>{{ __('The 3D view needs JavaScript.') }}</noscript>
                        <span class="garage-live-only">{{ __('Building the car...') }}</span>
                    </p>
                    <p data-stage-label hidden class="pointer-events-none absolute left-0 top-0 whitespace-nowrap bg-ink px-2 py-1 font-mono text-[11px] text-paper"></p>
                    <div class="garage-live-only absolute bottom-3 right-3 flex flex-col gap-1">
                        <button type="button" data-zoom="0.75" class="size-9 border border-ink/25 bg-paper font-mono text-lg leading-none text-ink transition hover:bg-ink hover:text-paper" aria-label="{{ __('Zoom in') }}">+</button>
                        <button type="button" data-zoom="1.33" class="size-9 border border-ink/25 bg-paper font-mono text-lg leading-none text-ink transition hover:bg-ink hover:text-paper" aria-label="{{ __('Zoom out') }}">&minus;</button>
                    </div>
                </div>

                <fieldset data-controls disabled class="garage-live-only min-w-0 space-y-4 disabled:opacity-50 lg:mt-4">
                    <legend class="sr-only">{{ __('3D view controls') }}</legend>

                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="{{ __('Camera') }}">
                        @foreach (['car' => __('Whole car'), 'engine' => __('Engine bay'), 'front' => __('Front'), 'side' => __('Side'), 'rear' => __('Rear'), 'under' => __('Underneath')] as $view => $label)
                            <button type="button" data-camera="{{ $view }}" class="{{ $button }}">{{ $label }}</button>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center gap-x-8 gap-y-3">
                        <div class="flex items-center gap-1.5" role="radiogroup" aria-label="{{ __('Bodywork') }}">
                            <span class="{{ $small }} mr-1 text-ink/60">{{ __('Body') }}</span>
                            @foreach (['solid' => __('Solid'), 'xray' => __('X-ray'), 'hidden' => __('Off')] as $mode => $label)
                                <label class="{{ $chip }}"><input type="radio" name="garage-body" value="{{ $mode }}" data-body class="sr-only" @checked($mode === 'xray')>{{ $label }}</label>
                            @endforeach
                        </div>
                        <label class="flex min-w-52 flex-1 items-center gap-3">
                            <span class="{{ $small }} shrink-0 text-ink/60">{{ __('Pull apart') }}</span>
                            <input type="range" min="0" max="100" value="0" data-explode autocomplete="off" class="h-6 w-full accent-azuki">
                        </label>
                    </div>

                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="{{ __('Show or hide systems') }}">
                        @foreach (collect($systems)->except('body') as $key => $name)
                            <label class="{{ $chip }}"><input type="checkbox" value="{{ $key }}" data-system-toggle autocomplete="off" class="sr-only" checked>{{ $name }}</label>
                        @endforeach
                        <button type="button" data-only-none class="{{ $small }} px-2 py-1.5 text-azuki underline underline-offset-4">{{ __('All on / off') }}</button>
                    </div>

                    <p class="font-mono text-[11px] leading-relaxed text-ink/60">{{ __('Drag to turn, right-drag or two fingers to slide, and click a part to read about it. Click the car first to zoom with the wheel.') }}</p>
                </fieldset>
            </div>

            <div data-panel class="min-w-0">
                {{-- Search, faults and parts --}}
                <section data-view id="garage-home" class="is-open">
                    @if ($logbook->isNotEmpty())
                        <a href="#garage-logbook" class="mb-6 block border border-ink/25 bg-sand p-3 font-mono text-sm text-ink transition hover:border-azuki hover:text-azuki focus-visible:outline-2 focus-visible:outline-azuki">
                            <span class="{{ $small }} flex justify-between gap-3"><span>{{ __('Logbook') }}</span><span aria-hidden="true">&rarr;</span></span>
                            <span class="mt-1 block break-words text-xs text-ink/70">{{ __('Last: :title, :date', ['title' => $logbook->first()->title, 'date' => $logbook->first()->done_on->format('j M Y')]) }}</span>
                        </a>
                    @endif

                    <h2 data-view-title tabindex="-1" class="font-display text-2xl uppercase text-ink outline-none">{{ __("What's it doing?") }}</h2>

                    <form data-search-form role="search" class="garage-live-only mt-3">
                        <label for="garage-search" class="sr-only">{{ __('Describe the problem or type a fault code') }}</label>
                        <input id="garage-search" type="search" data-search autocomplete="off" spellcheck="false" placeholder="{{ __('e.g. whistle, or P0299') }}"
                            class="w-full border border-ink/30 bg-sand px-3 py-3 font-mono text-base text-ink placeholder:text-ink/45 focus:border-ink focus:outline-2 focus:outline-azuki">
                    </form>

                    <div data-code-results aria-live="polite" class="mt-3 space-y-2 empty:hidden"></div>
                    <template data-code-template>
                        <div class="border-l-4 border-azuki bg-sand p-3 font-mono text-sm text-ink">
                            <strong data-code></strong>
                            <p data-meaning class="mt-1 leading-relaxed"></p>
                            <a href="#garage-home" class="mt-2 inline-block text-azuki underline underline-offset-4">{{ __('See what to check') }} &rarr;</a>
                        </div>
                    </template>

                    <p data-no-results hidden role="status" class="mt-6 font-mono text-sm leading-relaxed text-ink/70">{{ __('Nothing matches. Try one plain word for what you see, hear or smell, like "smoke", "knock" or "diesel".') }}</p>

                    <div data-fault-section class="mt-6">
                        <h3 class="{{ $small }} text-ink/60">{{ __('Faults') }}</h3>
                        <ul data-fault-list class="mt-2 divide-y divide-dashed divide-ink/15 border-y border-ink/15">
                            @foreach ($faults as $key => $fault)
                                <li data-fault="{{ $key }}">
                                    <a href="#fault-{{ $key }}" data-fault-link data-keywords="{{ $fault['keywords'] }}" class="group flex items-baseline justify-between gap-3 py-2.5 font-mono text-sm text-ink transition hover:text-azuki">
                                        <span>{{ $fault['title'] }}</span>
                                        <span class="shrink-0 text-[10px] {{ $fault['urgency'] === 'stop' ? 'text-azuki' : 'text-ink/50' }}">{{ $fault['urgency'] === 'stop' ? $urgency['stop'][0] : $fault['group'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div data-part-section class="mt-8">
                        <h3 class="{{ $small }} text-ink/60">{{ __('Parts') }}</h3>
                        <p class="mt-2 font-mono text-xs leading-relaxed text-ink/70">{{ __(':count parts are ticked. Those are checked on this car, from photos or by working on it. Another :manual have their place checked in Jaguar\'s workshop manual. The rest are drawn from the handbook, sellers and how these cars are usually built.', ['count' => $parts->whereNotNull('checked')->count(), 'manual' => $parts->whereNull('checked')->whereNotNull('manual')->count()]) }}</p>
                        <div class="mt-2 divide-y divide-dashed divide-ink/15 border-y border-ink/15">
                            @foreach ($partsBySystem as $system => $group)
                                <details data-part-group class="group font-mono text-sm">
                                    <summary class="flex cursor-pointer list-none items-center justify-between py-2.5 text-ink hover:text-azuki [&::-webkit-details-marker]:hidden">
                                        {{ $systems[$system] }}
                                        <span class="flex items-center gap-2 text-[10px] text-ink/50">{{ $group->count() }}
                                            <svg class="size-3 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                        </span>
                                    </summary>
                                    <ul class="pb-3">
                                        @foreach ($group as $key => $part)
                                            <li><a href="#part-{{ $key }}" data-part-link="{{ $key }}" data-system="{{ $system }}" data-name="{{ $part['name'] }}" data-numbers="{{ implode(' ', array_column($numbers[$key] ?? [], 'number')) }}" class="block py-1.5 pl-3 text-ink/75 transition hover:text-azuki">{{ $part['name'] }}@isset($part['checked']) <span aria-hidden="true">&check;</span><span class="sr-only">{{ __('(checked on this car)') }}</span>@endisset</a></li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endforeach
                        </div>
                    </div>
                </section>

                @if ($logbook->isNotEmpty())
                    <x-logbook :entries="$logbook" :show-costs="$showCosts" />
                @endif

                {{-- One section per fault --}}
                @foreach ($faults as $key => $fault)
                    <section data-view data-fault="{{ $key }}" id="fault-{{ $key }}" class="font-mono text-sm leading-relaxed text-ink">
                        <a href="#garage-home" class="{{ $small }} garage-live-only text-azuki underline underline-offset-4">&larr; {{ __('All faults') }}</a>
                        <h2 data-view-title tabindex="-1" class="mt-4 font-display text-2xl leading-tight text-ink outline-none">{{ $fault['title'] }}</h2>
                        <p class="mt-3 flex flex-wrap items-center gap-2 text-[10px]">
                            <span class="{{ $small }} px-2 py-1 {{ $urgency[$fault['urgency']][1] }}">{{ $urgency[$fault['urgency']][0] }}</span>
                            @if ($codesByFault->has($key))
                                <span class="text-[11px] text-ink/60">{{ $codesByFault[$key]->join(' ') }}</span>
                            @endif
                        </p>
                        <p class="mt-4">{{ $fault['summary'] }}</p>

                        @if ($fault['safety'])
                            <p class="mt-4 border-l-4 border-azuki bg-sand p-3"><strong class="{{ $small }} mb-1 block text-azuki">{{ __('Safety') }}</strong>{{ $fault['safety'] }}</p>
                        @endif

                        <h3 class="{{ $small }} mt-6 text-ink/60">{{ __('Check in this order') }}</h3>
                        <ol class="mt-2 border-t border-ink/15">
                            @foreach ($fault['checks'] as $check)
                                <li data-check="{{ $check['part'] }}" class="garage-check border-b border-ink/15 py-4 pl-3">
                                    <h4 class="font-semibold">
                                        <span class="garage-check-title">{{ $loop->iteration }}. {{ $check['title'] }}</span>
                                    </h4>
                                    <p class="mt-1 text-ink/80">{{ $check['how'] }}</p>
                                    <div class="garage-live-only mt-3 flex flex-wrap gap-1.5">
                                        <button type="button" data-show class="{{ $button }}">{{ __('Show me') }}</button>
                                        <button type="button" data-mark="fine" aria-pressed="false" class="{{ $button }} aria-pressed:bg-ink aria-pressed:text-paper">{{ __('Looks fine') }}</button>
                                        <button type="button" data-mark="found" aria-pressed="false" class="{{ $button }} aria-pressed:border-azuki aria-pressed:bg-azuki aria-pressed:text-paper">{{ __('Found a problem') }}</button>
                                    </div>
                                    <p data-fix class="mt-3 bg-sand p-3">
                                        <strong>{{ __('What to do:') }}</strong> {{ $check['fix'] }}
                                        @isset($check['goto'])
                                            <a href="#fault-{{ $check['goto'] }}" class="mt-1 block text-azuki underline underline-offset-4">{{ $faults[$check['goto']]['title'] }} &rarr;</a>
                                        @endisset
                                    </p>
                                    <p class="mt-3 text-[11px]"><a href="#part-{{ $check['part'] }}" class="text-ink/60 underline decoration-ink/30 underline-offset-4 hover:text-azuki">{{ __('About:') }} {{ $parts[$check['part']]['name'] }}</a></p>
                                </li>
                            @endforeach
                        </ol>
                        <p data-progress role="status" class="mt-4 font-semibold"></p>
                        <button type="button" data-restart hidden class="{{ $button }} mt-3">{{ __('Start again') }}</button>
                    </section>
                @endforeach

                {{-- One section per part --}}
                @foreach ($parts as $key => $part)
                    <section data-view data-part="{{ $key }}" id="part-{{ $key }}" class="font-mono text-sm leading-relaxed text-ink">
                        <a href="#garage-home" class="{{ $small }} garage-live-only text-azuki underline underline-offset-4">&larr; {{ __('All faults and parts') }}</a>
                        <p class="{{ $small }} mt-4 text-ink/60">{{ $systems[$part['system']] }}</p>
                        <h2 data-view-title tabindex="-1" class="mt-1 font-display text-2xl leading-tight text-ink outline-none">{{ $part['name'] }}</h2>
                        <dl class="mt-4 space-y-4">
                            @foreach ([__('Where it is') => $part['where'], __('What it does') => $part['does'], __('Signs of trouble') => $part['signs']] as $term => $text)
                                <div>
                                    <dt class="{{ $small }} text-ink/60">{{ $term }}</dt>
                                    <dd class="mt-1">{{ $text }}</dd>
                                </div>
                            @endforeach
                            @foreach ([__('Checked on this car') => isset($part['checked']) ? ($part['checked'] === 'photo' ? __('Yes, in a photo.') : __('Yes, by the owner.')) : null, __('Done on this car') => $part['done'] ?? null, __("Number on this car's part") => $part['marked'] ?? null] as $term => $text)
                                @isset($text)
                                    <div class="border-l-4 border-ink pl-3">
                                        <dt class="{{ $small }} text-ink/60">{{ $term }}</dt>
                                        <dd class="mt-1">{{ $text }}</dd>
                                    </div>
                                @endisset
                            @endforeach
                            @if ($logbookByPart[$key]->isNotEmpty())
                                <div class="border-l-4 border-azuki pl-3">
                                    <dt class="{{ $small }} text-ink/60">{{ __('In the logbook') }}</dt>
                                    @foreach ($logbookByPart[$key] as $entry)
                                        <dd class="mt-1"><a href="#log-{{ $entry->id }}" class="text-azuki underline underline-offset-4">{{ $entry->title }}</a>, {{ $entry->done_on->format('F Y') }}</dd>
                                    @endforeach
                                </div>
                            @endif
                            @isset($part['manual'])
                                <div class="border-l-4 border-ink/25 pl-3">
                                    <dt class="{{ $small }} text-ink/60">{{ __('Checked in the workshop manual') }}</dt>
                                    <dd class="mt-1">{{ $part['manual'] === 'car' ? __('Yes, its place matches the XF pages.') : __('Yes, for this engine. The manual shows it fitted in a different car.') }}</dd>
                                </div>
                            @endisset
                            @foreach ($part['specs'] ?? [] as $spec)
                                <div class="border-l-4 border-ink/25 pl-3">
                                    <dt class="{{ $small }} text-ink/60">{{ $spec['label'] }}</dt>
                                    <dd class="mt-1">{{ $spec['value'] }}</dd>
                                </div>
                            @endforeach
                            @isset($fusesByPart[$key])
                                <div class="border-l-4 border-ink/25 pl-3">
                                    <dt class="{{ $small }} text-ink/60">{{ __('Fuses') }}</dt>
                                    @foreach ($fusesByPart[$key] as $fuse)
                                        <dd class="mt-1">{{ $fuse['fuse'] }}, {{ $fuse['amps'] }} A ({{ $fuse['colour'] }}), <a href="#part-{{ $fuse['box'] }}" class="text-azuki underline underline-offset-4">{{ $parts[$fuse['box']]['name'] }}</a></dd>
                                    @endforeach
                                </div>
                            @endisset
                        </dl>
                        @isset($fuses[$key])
                            <table class="mt-6 w-full text-left text-xs">
                                <caption class="{{ $small }} pb-2 text-left text-ink/60">{{ __('Fuses for the 2.2 diesel saloon') }}</caption>
                                <thead class="border-y border-ink/15">
                                    <tr>
                                        <th scope="col" class="py-2 pr-3 font-semibold">{{ __('Fuse') }}</th>
                                        <th scope="col" class="py-2 pr-3 font-semibold">{{ __('Amps') }}</th>
                                        <th scope="col" class="py-2 font-semibold">{{ __('Feeds') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-dashed divide-ink/15">
                                    @foreach ($fuses[$key] as $fuse)
                                        <tr class="align-top">
                                            <th scope="row" class="py-2 pr-3 font-normal">{{ $fuse['fuse'] }}</th>
                                            <td class="whitespace-nowrap py-2 pr-3">{{ $fuse['amps'] }} <span class="text-ink/60">{{ $fuse['colour'] }}</span></td>
                                            <td class="py-2">{{ $fuse['circuit'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <p class="mt-3 text-xs text-ink/70">{{ __('Turn the ignition off first and fit the same rating. If a new fuse blows too, find out why before trying another.') }}</p>
                        @endisset
                        @if (isset($part['specs']) || isset($fuses[$key]) || isset($fusesByPart[$key]))
                            <p class="mt-3 text-[11px] text-ink/60">{{ __("Figures and fuses are from Jaguar's XF handbook (JJM 10 02 40 132) and its 2011 to 2015 workshop manual. Check them against your own car before relying on them.") }}</p>
                        @endif
                        @isset($numbers[$key])
                            <table class="mt-6 w-full text-left text-xs">
                                <caption class="{{ $small }} pb-2 text-left text-ink/60">{{ __('Jaguar part numbers') }}</caption>
                                <thead class="sr-only">
                                    <tr><th scope="col">{{ __('Part') }}</th><th scope="col">{{ __('Number') }}</th></tr>
                                </thead>
                                <tbody class="divide-y divide-dashed divide-ink/15 border-y border-ink/15">
                                    @foreach ($numbers[$key] as $number)
                                        <tr class="align-top">
                                            <th scope="row" class="py-2 pr-3 font-normal">{{ $number['name'] }}@isset($number['note'])<span class="block text-ink/60">{{ $number['note'] }}</span>@endisset</th>
                                            <td class="whitespace-nowrap py-2 text-right">{{ $number['number'] }}<span class="block text-ink/60">{{ trans_choice('{1} :count seller|[2,*] :count sellers', count($number['sellers'])) }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <p class="mt-3 text-[11px] text-ink/60">{{ __('Numbers are from sellers that list them for the 2.2 diesel, including Jaguar\'s own parts shop for a few. Later numbers can replace these, so give the seller your VIN before you order.') }}</p>
                        @endisset
                        @if ($faultsByPart[$key]->isNotEmpty())
                            <h3 class="{{ $small }} mt-6 text-ink/60">{{ __('Faults that check this part') }}</h3>
                            <ul class="mt-2 divide-y divide-dashed divide-ink/15 border-y border-ink/15">
                                @foreach ($faultsByPart[$key] as $faultKey => $title)
                                    <li><a href="#fault-{{ $faultKey }}" class="block py-2.5 transition hover:text-azuki">{{ $title }} &rarr;</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endforeach
            </div>

            <script type="application/json" data-codes>@json($codes)</script>
        </div>

        <aside class="mt-12 border-t border-ink/15 pt-6 font-mono text-xs leading-relaxed text-ink/70">
            <h2 class="{{ $small }} text-ink">{{ __('Before you pick up a spanner') }}</h2>
            <p class="mt-2 max-w-3xl">{{ __("The model is drawn by hand, not from Jaguar's CAD. The body follows the scale drawings in Jaguar's handbook to a couple of centimetres. The top of the engine bay was placed from a photo of one. The other parts are the right kind of thing in roughly the right place, but sizes, bolt counts and wire routes aren't exact. Most figures shown on a part come from Jaguar's handbook. Use the workshop manual for every other torque figure, and for anything to do with brakes, airbags or fuel.") }}</p>
            <p class="mt-2 max-w-3xl">{{ __('This is a hobby guide with no link to Jaguar. If you are not sure, ask a mechanic.') }}</p>
        </aside>
    </x-glass-panel>
</x-layouts.site>
