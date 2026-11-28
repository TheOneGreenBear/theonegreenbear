<x-layouts.site :title="__('About me')">
    <x-glass-panel class="w-full max-w-6xl p-6 md:p-10">
        <x-file-header
            number="00"
            :title="__('About me')"
            :subtitle="$tagline"
            :stats="$stats"
        />

        <div class="grid gap-10 lg:grid-cols-[1fr_20rem]">
            <div>
                <section aria-labelledby="bio-heading">
                    <h2 id="bio-heading" class="sr-only">{{ __('Biography') }}</h2>
                    <div class="file-prose max-w-2xl">{!! $body !!}</div>
                </section>

                <section id="now" aria-labelledby="now-heading" class="mt-14 scroll-mt-24 border border-ink/15 bg-sand p-6 md:p-8">
                    <div class="flex flex-wrap items-baseline justify-between gap-3">
                        <h2 id="now-heading" class="font-display text-3xl uppercase leading-none text-ink">{{ __('Now') }}<span class="text-azuki">.</span></h2>
                        @if ($nowUpdated)
                            <p class="font-mono text-[10px] uppercase tracking-[0.25em] text-ink/50">
                                {{ __('Updated') }} <time datetime="{{ $nowUpdated->toDateString() }}">{{ $nowUpdated->format('j M Y') }}</time>
                            </p>
                        @endif
                    </div>
                    <p class="mt-2 font-mono text-[10px] uppercase tracking-[0.25em] text-ink/50">{{ __('What I\'m focused on at the moment.') }}</p>
                    <div class="file-prose mt-6">{!! $now !!}</div>
                </section>
            </div>

            <!-- Dossier card: quick facts, skills and links. -->
            <aside class="space-y-8 font-mono" aria-label="{{ __('Quick facts') }}">
                <div class="relative border border-ink/15 p-5">
                    <span class="absolute -top-px -left-px size-3 border-t-2 border-l-2 border-ink" aria-hidden="true"></span>
                    <span class="absolute -right-px -bottom-px size-3 border-r-2 border-b-2 border-ink" aria-hidden="true"></span>

                    <img src="{{ asset('img/TheOneGreenBearLogo.png') }}" alt="" class="mx-auto w-32">

                    <dl class="mt-6 space-y-3 text-xs">
                        @if ($role)
                            <div class="flex justify-between gap-4 border-b border-dashed border-ink/15 pb-2">
                                <dt class="uppercase tracking-[0.2em] text-ink/50">{{ __('Role') }}</dt>
                                <dd class="text-right text-ink">{{ $role }}</dd>
                            </div>
                        @endif
                        @if ($location)
                            <div class="flex justify-between gap-4 border-b border-dashed border-ink/15 pb-2">
                                <dt class="uppercase tracking-[0.2em] text-ink/50">{{ __('Based in') }}</dt>
                                <dd class="text-right text-ink">{{ $location }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between gap-4">
                            <dt class="uppercase tracking-[0.2em] text-ink/50">{{ __('Status') }}</dt>
                            <dd class="flex items-center gap-2 text-ink"><span class="hud-blink size-1.5 bg-azuki" aria-hidden="true"></span>{{ __('Active') }}</dd>
                        </div>
                    </dl>
                </div>

                @if ($skills->isNotEmpty())
                    <div>
                        <h2 class="mb-3 text-[10px] uppercase tracking-[0.3em] text-ink/60">{{ __('Toolkit') }}</h2>
                        <ul class="flex flex-wrap gap-1.5">
                            @foreach ($skills as $skill)
                                <li class="border border-ink/20 px-2 py-1 text-[11px] text-ink">{{ $skill }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <x-social-links :socials="$socials" heading />

                <div class="flex flex-col gap-2 text-xs uppercase tracking-[0.2em]">
                    <a href="{{ route('uses') }}" class="flex items-center justify-between border border-ink/20 px-3 py-2 text-ink transition hover:bg-ink hover:text-paper">{{ __('What I use') }} <span aria-hidden="true">&rarr;</span></a>
                    <a href="{{ route('contact') }}" class="flex items-center justify-between bg-azuki px-3 py-2 text-paper transition hover:bg-azuki-dark">{{ __('Get in touch') }} <span aria-hidden="true">&rarr;</span></a>
                </div>
            </aside>
        </div>
    </x-glass-panel>
</x-layouts.site>
