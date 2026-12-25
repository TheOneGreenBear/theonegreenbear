@props([
    'title' => null,
    // For search results and link previews (see partials/meta): a description (the About tagline when
    // not given), an image, the kind of page, and the page number of a list.
    'description' => null,
    'image' => null,
    'type' => 'website',
    'page' => 1,
    // Centre the content vertically (single forms like login). Content pages align to the top, so their
    // heading and tabs stay put when the content below changes height.
    'centered' => false,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['nightVision' => true])
        @stack('head')
    </head>
    {{-- Same framed look as the home page: a fog-paper window over the drifting fog, navbar on top, grain over everything. --}}
    <body class="theme-greenbear grain relative h-screen w-full overflow-hidden bg-sand text-ink antialiased">
        {{-- Fog backdrop behind the window (clipped so it can never widen the page). --}}
        <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
            <div class="bg-fog absolute inset-0"></div>
        </div>

        {{-- Lenis smooths this window's scrolling (resources/js/SmoothScroll.js). --}}
        <div class="no-scrollbar absolute inset-3 overflow-y-auto border border-ink/15 bg-paper window-frame md:inset-10 lg:inset-16" data-smooth-scroll>
            <div class="relative flex min-h-full flex-col">
                <div class="sticky top-0 z-40">
                    <x-navbar />
                    @stack('under-nav')
                </div>

                @if (session('favourite_status'))
                    {{-- One-line status from a plain form post (e.g. saving a favourite). Plain markup, since
                         not every page loads Alpine. --}}
                    <p role="status" class="mx-4 mt-4 flex items-center gap-3 bg-ink px-4 py-2 font-mono text-xs uppercase tracking-[0.2em] text-paper md:mx-10">
                        <span class="size-1.5 bg-azuki" aria-hidden="true"></span>
                        {{ session('favourite_status') }}
                    </p>
                @endif

                <main class="flex flex-1 justify-center p-4 md:p-10 {{ $centered ? 'items-center' : 'items-start' }}">
                    {{ $slot }}
                </main>
            </div>
        </div>

        <x-quick-search />

        @fluxScripts
    </body>
</html>
