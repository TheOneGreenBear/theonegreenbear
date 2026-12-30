<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.meta', ['description' => $about['tagline']])
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.png" type="image/png" sizes="192x192">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="alternate" type="application/rss+xml" title="{{ config('app.name') }}" href="{{ route('feed') }}">

        <meta name="theme-color" content="#d8dad1">

        @include('partials.assets')
        @include('partials.night-vision')
    </head>
    
<body class="grain antialiased h-screen w-full relative overflow-hidden bg-sand text-ink">
    {{-- Fog backdrop behind the window (clipped so it can never widen the page). --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="bg-fog absolute inset-0"></div>
    </div>

    <!-- Fog-paper window over the drifting fog. Lenis smooths its scrolling and the sections below
         stack like scenes as you scroll (resources/js/SmoothScroll.js). -->
    <div class="absolute inset-3 md:inset-10 lg:inset-16 border border-ink/15 bg-paper window-frame overflow-y-auto no-scrollbar [container-type:size]" id="scroll-container" data-smooth-scroll>
    {{-- Everything scrolls inside this one box, so Lenis can watch its size. Sections are at least
         one window tall (100cqh: the scroll window's height). --}}
    <div>

    <!-- Navbar: sticks to the top of the window frame itself, so it always lines up with it.
         The zero-height wrapper means it floats over the hero instead of pushing it down. -->
    <div class="sticky top-0 z-40 h-0">
        <x-navbar />
    </div>

    <!-- Hero: an intel-file title card. Title and intro on the left, the green bear with a blurred
         ghost of itself on the right, tied together by thin HUD lines that draw themselves in on wider
         screens. A crosshair tracks the mouse (resources/js/Hud.js) and a scan line sweeps down. -->
    <div data-scene data-crosshair-area class="bg-hero-fog relative flex min-h-[100cqh] w-full items-center justify-center overflow-hidden px-6 pt-24 pb-28 md:px-16">

        <x-hud-lines class="pointer-events-none absolute inset-0 hidden h-full w-full text-ink md:block" />

        <span class="hud-scan pointer-events-none absolute inset-x-0 top-0 h-32" aria-hidden="true"></span>

        <!-- Crosshair: hairlines across the hero and a rotating square where they cross. -->
        <div class="pointer-events-none absolute inset-0 hidden md:block" aria-hidden="true">
            <span data-crosshair-x class="hud-crosshair absolute top-0 left-0 h-px w-full bg-ink/15"></span>
            <span data-crosshair-y class="hud-crosshair absolute top-0 left-0 h-full w-px bg-ink/15"></span>
            <span data-crosshair-box class="hud-crosshair absolute top-0 left-0">
                <span class="hud-reticle absolute -top-3 -left-3 block size-6 border border-ink/60"></span>
            </span>
        </div>
        <p data-hud-coords class="pointer-events-none absolute right-8 bottom-8 hidden font-mono text-[10px] tracking-[0.3em] text-ink/50 md:block" aria-hidden="true">X 0000 · Y 0000</p>

        <div class="relative z-10 grid w-full max-w-6xl items-center gap-10 md:grid-cols-[1.1fr_1fr]">
            <div class="order-2 md:order-1">
                <p class="flex items-center gap-3 font-mono text-[10px] uppercase tracking-[0.3em] text-ink/70">
                    <span class="bg-ink px-1.5 py-0.5 text-paper">01</span>
                    <span data-scramble data-scramble-delay="200">Subject file</span>
                </p>

                <p data-scramble data-scramble-delay="400" class="mt-8 font-mono text-sm uppercase tracking-[0.8em] text-ink md:text-base">The one</p>
                <h1 class="glitch-title mt-2 font-display text-6xl uppercase leading-[0.9] text-ink sm:text-7xl lg:text-8xl">
                    Green<br>bear<span class="text-azuki">.</span>
                </h1>

                <p class="mt-8 max-w-sm text-justify font-mono text-[11px] uppercase leading-relaxed tracking-wide text-ink/70">
                    Games, anime, music and code. What I play, watch, listen to and build, pulled live from
                    Steam, MyAnimeList, Spotify and GitHub.
                </p>

                <x-social-links :socials="$socials" class="mt-8" />
            </div>

            <!-- The bear: blurred grey ghost behind, the green bear in front, corner brackets around it. -->
            <div class="relative order-1 mx-auto md:order-2" style="width: min(380px, 62vw, 40vh);">
                <x-bear large aria-hidden="true" class="bear-ghost pointer-events-none absolute inset-0 w-full translate-x-[14%] translate-y-[4%] scale-125" />

                <div class="parallax-logo relative">
                    <x-bear large id="parallax-logo" fetchpriority="high" class="w-full" />
                </div>

                <span class="absolute -top-4 -left-4 size-4 border-t border-l border-ink/60" aria-hidden="true"></span>
                <span class="absolute -top-4 -right-4 size-4 border-t border-r border-ink/60" aria-hidden="true"></span>
                <span class="absolute -bottom-4 -left-4 size-4 border-b border-l border-ink/60" aria-hidden="true"></span>
                <span class="absolute -right-4 -bottom-4 size-4 border-r border-b border-ink/60" aria-hidden="true"></span>
            </div>
        </div>

        <!-- scroll down arrow -->
        <x-scrolldown-arrow />

    </div>

    <!-- Explore: numbered bento grid -->
    <section data-scene class="relative flex min-h-[100cqh] w-full flex-col border-t border-ink/10 bg-paper px-6 pt-24 pb-16 md:px-12 lg:px-16">
        <header data-reveal class="mb-6 md:mb-8">
            <h2 class="font-display text-4xl uppercase leading-none text-ink md:text-6xl">Explore <span class="text-azuki">//</span></h2>
            <p class="mt-4 max-w-xl font-mono text-[11px] uppercase leading-relaxed tracking-[0.3em] text-ink/60">
                Games, anime, music and code, kept up to date automatically.
            </p>
        </header>

        <div class="grid flex-1 grid-cols-2 gap-2 md:grid-cols-4 md:grid-rows-2">
            <x-bento-tile number="01" label="Projects" :href="route('projects')" class="md:row-span-2"
                :status="$latestProject ? 'Latest: '.$latestProject->displayName() : 'Things I\'ve built'">
                <x-slot:icon>
                    <svg class="size-full" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 7l-5 5 5 5M16 7l5 5-5 5M14 4l-4 16"/></svg>
                </x-slot:icon>
            </x-bento-tile>

            <x-bento-tile number="02" label="Games" :href="route('games')"
                :status="$lastPlayed ? 'Last played: '.$lastPlayed->name : 'What I play'">
                <x-slot:icon>
                    <svg class="size-full" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="6" width="20" height="12" rx="6"/><path d="M6 12h4M8 10v4"/><circle cx="15" cy="11" r="0.8"/><circle cx="17.5" cy="13" r="0.8"/></svg>
                </x-slot:icon>
            </x-bento-tile>

            <x-bento-tile number="03" label="Anime" :href="route('anime')"
                :status="$nowWatching ? 'Watching: '.$nowWatching->title : 'What I watch'">
                <x-slot:icon>
                    <svg class="size-full" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M8 3l4 4 4-4M10 11v6l5-3z"/></svg>
                </x-slot:icon>
            </x-bento-tile>

            <x-bento-tile number="04" label="Spotify" :href="route('spotify')" class="md:row-span-2"
                :status="$listening ? $listening['label'].': '.$listening['track']['name'].' – '.$listening['track']['artists'] : 'What I listen to'">
                <x-slot:icon>
                    <svg class="size-full" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                </x-slot:icon>
            </x-bento-tile>

            <x-bento-tile number="05" label="Gym" :href="route('gym')" class="col-span-2 md:col-span-1"
                :status="$lastWorkout ? 'Last session: '.$lastWorkout->title.' · '.$lastWorkout->performed_on->diffForHumans() : 'Training log'">
                <x-slot:icon>
                    <svg class="size-full" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="7" width="3" height="10" rx="1"/><rect x="17" y="7" width="3" height="10" rx="1"/><path d="M7 12h10M2 10v4M22 10v4M2 12h2M20 12h2"/></svg>
                </x-slot:icon>
            </x-bento-tile>

            <x-bento-tile number="06" label="Connect" :href="route('contact')" accent class="col-span-2 md:col-span-1"
                status="Send a message, sign the guestbook">
                <x-slot:icon>
                    <svg class="size-full" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="1"/><path d="m3 7 9 6 9-6"/></svg>
                </x-slot:icon>
            </x-bento-tile>
        </div>

        <!-- scroll down arrow -->
        <x-scrolldown-arrow />
    </section>

    {{-- Activity log: one timeline across games, anime, code, gym and the blog. --}}
    @if ($activity->isNotEmpty())
        <section data-scene class="relative box-border flex min-h-[100cqh] w-full items-center justify-center border-t border-ink/10 bg-paper px-6 py-24 md:px-16">
            <div class="w-full max-w-4xl">
                <h2 data-reveal class="font-display text-4xl uppercase leading-none text-ink md:text-6xl">Activity log <span class="text-azuki">//</span></h2>
                <p class="mt-4 flex items-center gap-3 font-mono text-[11px] uppercase tracking-[0.3em] text-ink/60">
                    {{ __('Latest entries, pulled in automatically') }}
                    <span class="hud-blink inline-block size-1.5 bg-azuki" aria-hidden="true"></span>
                </p>

                @php
                    $tags = ['post' => 'Blog', 'game' => 'Steam', 'anime' => 'Anime', 'code' => 'GitHub', 'gym' => 'Gym', 'record' => 'PB', 'car' => 'Garage'];
                @endphp
                <ol class="mt-10 border-t border-ink/15 font-mono">
                    @foreach ($activity as $event)
                        <li class="group grid grid-cols-[4.5rem_1fr] items-baseline gap-x-4 border-b border-dashed border-ink/15 py-3 sm:grid-cols-[6.5rem_4.5rem_1fr]">
                            <time datetime="{{ $event['dateOnly'] ? $event['at']->toDateString() : $event['at']->toIso8601String() }}"
                                  title="{{ $event['dateOnly'] ? $event['at']->format('j M Y') : $event['at']->format('j M Y, H:i') }}"
                                  class="text-[10px] uppercase tracking-[0.2em] text-ink/50">
                                {{ $event['at']->format('j M') }}<span class="hidden sm:inline">{{ $event['dateOnly'] ? '' : ' · '.$event['at']->format('H:i') }}</span>
                            </time>
                            <span class="hidden sm:block">
                                <span class="px-1.5 py-0.5 text-[10px] uppercase tracking-wider {{ $event['type'] === 'record' ? 'bg-azuki text-paper' : 'bg-ink text-paper' }}">{{ $tags[$event['type']] }}</span>
                            </span>
                            <p class="min-w-0 text-sm text-ink/80">
                                <span class="text-ink/50">{{ $event['verb'] }}</span>
                                @if ($event['url'])
                                    <a href="{{ $event['url'] }}" @if ($event['external']) target="_blank" rel="noopener" @endif class="text-ink underline-offset-4 hover:text-azuki hover:underline">{{ $event['title'] }}</a>
                                @else
                                    <span class="text-ink">{{ $event['title'] }}</span>
                                @endif
                                @if ($event['detail'])
                                    <span class="block text-[11px] text-ink/45 sm:inline sm:before:content-['·_']">{{ $event['detail'] }}</span>
                                @endif
                            </p>
                        </li>
                    @endforeach
                </ol>
                <a href="{{ route('debrief') }}" class="mt-6 inline-block font-mono text-xs uppercase tracking-[0.2em] text-azuki underline underline-offset-4">{{ __('The whole year') }} &rarr;</a>
            </div>

            <!-- scroll down arrow -->
            <x-scrolldown-arrow />
        </section>
    @endif

    <!-- About + latest from the blog -->
    <section data-scene class="relative box-border flex min-h-[100cqh] w-full items-center justify-center border-t border-ink/10 bg-sand px-6 py-24 md:px-16">
        <div class="grid w-full max-w-6xl gap-12 md:grid-cols-2">
            <div>
                <h2 data-reveal class="font-display text-4xl uppercase leading-none text-ink md:text-6xl">About me <span class="text-azuki">//</span></h2>
                <p class="mt-4 font-mono text-[11px] uppercase tracking-[0.3em] text-ink/60">{{ $about['tagline'] }}</p>
                <p class="mt-8 max-w-md whitespace-pre-line font-mono text-sm leading-relaxed text-ink/80">{{ Str::limit(strip_tags($about['body']), 320) }}</p>
                <div class="mt-8 flex flex-wrap gap-2 font-mono text-xs uppercase tracking-[0.2em]">
                    <a href="{{ route('about') }}" class="bg-ink px-4 py-2 text-paper transition hover:bg-azuki">{{ __('Read the file') }} &rarr;</a>
                    <a href="{{ route('uses') }}" class="border border-ink/20 px-4 py-2 text-ink transition hover:bg-ink hover:text-paper">{{ __('What I use') }}</a>
                </div>
            </div>

            <div>
                <p class="flex items-center gap-3 font-mono text-[10px] uppercase tracking-[0.3em] text-ink/70">
                    <span class="bg-ink px-1.5 py-0.5 text-paper">07</span> {{ __('Latest from the blog') }}
                </p>
                @if ($latestPost)
                    <a href="{{ route('blog.show', $latestPost) }}" class="group mt-6 block border border-ink/15 bg-paper p-6 transition hover:border-azuki">
                        <p class="font-mono text-[10px] uppercase tracking-[0.2em] text-ink/50">{{ $latestPost->published_at->format('j M Y') }} &middot; {{ $latestPost->readingMinutes() }} {{ __('min read') }}</p>
                        <h3 class="mt-3 font-display text-3xl uppercase leading-none text-ink group-hover:text-azuki">{{ $latestPost->title }}</h3>
                        <p class="mt-4 line-clamp-3 font-mono text-xs leading-relaxed text-ink/70">{{ $latestPost->summary() }}</p>
                    </a>
                    <a href="{{ route('blog.index') }}" class="mt-4 inline-block font-mono text-xs uppercase tracking-[0.2em] text-azuki underline underline-offset-4">{{ __('All posts') }} &rarr;</a>
                @else
                    <p class="mt-6 font-mono text-sm text-ink/60">{{ __('The first post is on its way.') }}</p>
                @endif
            </div>
        </div>

        <!-- scroll down arrow -->
        <x-scrolldown-arrow />
    </section>

    <!-- Contact -->
    <section data-scene class="relative box-border flex min-h-[100cqh] w-full items-center justify-center bg-paper px-6 py-24 md:px-16">
        <div class="max-w-3xl text-center">
            <p class="flex items-center justify-center gap-3 font-mono text-[10px] uppercase tracking-[0.3em] text-ink/70">
                <span class="bg-ink px-1.5 py-0.5 text-paper">06</span> {{ __('Open channel') }}
                <span class="hud-blink inline-block size-1.5 bg-azuki" aria-hidden="true"></span>
            </p>
            <h2 data-reveal class="mt-6 font-display text-4xl uppercase leading-none text-ink md:text-6xl">Contact <span class="text-azuki">//</span></h2>
            <p class="mx-auto mt-6 max-w-md font-mono text-xs uppercase leading-relaxed tracking-[0.2em] text-ink/60">
                {{ __('Got a question, an idea or a recommendation? Get in touch, or leave a note in the guestbook.') }}
            </p>
            <div class="mt-10 flex flex-wrap justify-center gap-2 font-mono text-xs uppercase tracking-[0.2em]">
                <a href="{{ route('contact') }}" class="bg-azuki px-6 py-3 text-paper transition hover:bg-azuki-dark">{{ __('Send a message') }}</a>
                <a href="{{ route('guestbook') }}" class="border border-ink/20 px-6 py-3 text-ink transition hover:bg-ink hover:text-paper">{{ __('Sign the guestbook') }}</a>
            </div>
            <x-social-links :socials="$socials" class="mt-10 flex justify-center" />
        </div>

        <footer class="absolute inset-x-0 bottom-0 flex flex-wrap items-center justify-between gap-2 border-t border-ink/10 px-6 py-4 font-mono text-[10px] uppercase tracking-[0.2em] text-ink/40 md:px-16">
            <span>&copy; {{ now()->year }} {{ config('app.name') }}</span>
            <span class="flex gap-4">
                <a href="{{ route('feed') }}" class="hover:text-ink">RSS</a>
                <a href="{{ route('uses') }}" class="hover:text-ink">{{ __('Uses') }}</a>
                <a href="{{ route('guestbook') }}" class="hover:text-ink">{{ __('Guestbook') }}</a>
                <a href="{{ route('privacy') }}" class="hover:text-ink">{{ __('Privacy') }}</a>
            </span>
        </footer>
    </section>

    </div>
    </div>

    <x-quick-search />
</body>
