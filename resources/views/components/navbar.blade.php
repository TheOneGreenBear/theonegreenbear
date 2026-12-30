@php
  // Main links stay visible on desktop; the rest of the files sit under "More".
  $primary = [
      'home' => ['Home', 'home'],
      'about' => ['About', 'about'],
      'projects' => ['Projects', 'projects'],
      'blog.index' => ['Blog', 'blog.*'],
      'contact' => ['Contact', 'contact'],
  ];
  $more = [
      'games' => ['Games', 'games'],
      'anime' => ['Anime', 'anime'],
      'spotify' => ['Spotify', 'spotify'],
      'gym' => ['Gym', 'gym'],
      'garage' => ['Garage', 'garage'],
      'debrief' => ['Debrief', 'debrief'],
      'uses' => ['Uses', 'uses'],
      ...(\App\Models\Setting::get('station.enabled') ? ['station' => ['Station', 'station']] : []),
      'guestbook' => ['Guestbook', 'guestbook'],
      'privacy' => ['Privacy', 'privacy'],
  ];
  $moreActive = collect($more)->contains(fn ($link) => request()->routeIs($link[1]));
  // An address that doesn't exist never gets as far as the login, so the 404 page can't tell who is looking.
  $knowsVisitor = request()->route() !== null;

  // Small, widely spaced uppercase links; the current page gets an accent underline.
  $navLink = fn (bool $active) => 'px-3 py-2 font-mono text-xs uppercase tracking-[0.2em] transition '
      .($active ? 'text-ink underline decoration-azuki decoration-2 underline-offset-8' : 'text-ink/60 hover:text-ink');
  $mobileLink = fn (bool $active) => 'block rounded-md px-3 py-2 text-base font-mono '
      .($active ? 'bg-ink/5 text-ink' : 'text-ink/70 hover:bg-ink/5 hover:text-ink');
@endphp

<nav class="site-nav relative bg-paper/90 backdrop-blur-sm after:pointer-events-none after:absolute after:inset-x-0 after:bottom-0 after:h-px after:bg-ink/10">
  <div class="mx-auto max-w-7xl px-2 sm:px-6 lg:px-8">
    <div class="relative flex h-16 items-center justify-between">
      <div class="absolute inset-y-0 left-0 flex items-center lg:hidden">
        <!-- Mobile menu button-->
        <button type="button" data-menu-toggle aria-controls="mobile-menu" aria-expanded="false"
          class="relative inline-flex items-center justify-center rounded-md p-2 text-ink/60 hover:bg-ink/5 hover:text-ink focus:outline-2 focus:-outline-offset-1 focus:outline-azuki">
          <span class="absolute -inset-0.5"></span>
          <span class="sr-only">Open main menu</span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" data-slot="icon" aria-hidden="true" class="size-6 in-aria-expanded:hidden">
            <path d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" data-slot="icon" aria-hidden="true" class="size-6 not-in-aria-expanded:hidden">
            <path d="M6 18 18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </button>
      </div>
      <div class="flex flex-1 items-center justify-center lg:items-stretch lg:justify-start">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center transition hover:scale-105">
          <x-bear :alt="config('app.name')" class="h-10 w-auto" />
        </a>
        <div class="hidden lg:ml-6 lg:flex lg:items-center">
          <div class="flex items-center space-x-1">
            @foreach ($primary as $route => [$label, $pattern])
              @php($active = request()->routeIs($pattern))
              <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif class="{{ $navLink($active) }}">{{ __($label) }}</a>
            @endforeach

            <!-- "More" menu: a native <details> so it works without JavaScript; Navbar.js closes it on an outside click or Escape. -->
            <details class="group relative" data-menu>
              <summary class="{{ $navLink($moreActive) }} flex cursor-pointer list-none items-center gap-1 [&::-webkit-details-marker]:hidden">
                {{ __('More') }}
                <svg class="size-3 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
              </summary>
              <div class="absolute left-0 z-50 mt-3 w-48 border border-ink/15 bg-paper py-2 shadow-[0_14px_30px_-14px_rgb(20_20_20/0.45)]">
                @foreach ($more as $route => [$label, $pattern])
                  @php($active = request()->routeIs($pattern))
                  <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                     class="flex items-center justify-between px-4 py-2 font-mono text-xs uppercase tracking-[0.2em] transition {{ $active ? 'text-azuki' : 'text-ink/70 hover:bg-ink/5 hover:text-ink' }}">
                    {{ __($label) }}
                    <span class="text-[9px] text-ink/30">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                  </a>
                @endforeach
              </div>
            </details>
          </div>
        </div>
      </div>
      <div class="absolute inset-y-0 right-0 flex items-center gap-1 pr-2 lg:static lg:inset-auto lg:ml-6 lg:pr-0">
          <!-- Opens quick search (components/quick-search) -->
          <button type="button" data-search-open title="{{ __('Search (Ctrl+K)') }}" class="flex h-10 w-9 cursor-pointer items-center justify-center sm:w-10 text-ink/60 transition hover:text-ink focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-azuki">
            <span class="sr-only">{{ __('Search') }}</span>
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></svg>
          </button>
          <!-- Night vision (NightSwitch.js): a moon by day, a sun by night -->
          <button type="button" data-night-switch aria-pressed="false" title="{{ __('Night vision') }}" class="flex h-10 w-9 cursor-pointer items-center justify-center sm:w-10 text-ink/60 transition hover:text-ink focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-azuki">
            <span class="sr-only">{{ __('Night vision') }}</span>
            <svg class="size-4 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4 8.5 8.5 0 1 0 20 14.5Z"/></svg>
            <svg class="hidden size-4 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1 1M18 18l1 1M5 19l1-1M18 6l1-1"/></svg>
          </button>
          @auth
            @if (auth()->user()->isOwner())
              <a href="{{ route('admin.overview') }}" class="hidden px-3 py-1.5 font-mono text-xs uppercase tracking-[0.2em] text-azuki transition hover:text-azuki-dark sm:inline-block">{{ __('Admin') }}</a>
            @endif
            <a href="{{ route('dashboard') }}" class="relative flex size-8 items-center justify-center rounded-full bg-sand font-mono text-xs text-ink outline -outline-offset-1 outline-ink/10 hover:bg-sand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-azuki">
              <span class="sr-only">{{ __('Your file') }}</span>
              <span aria-hidden="true">{{ auth()->user()->initials() }}</span>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">
                @csrf
                <button type="submit" class="px-4 py-1.5 font-mono text-xs uppercase tracking-[0.2em] text-ink/60 hover:text-ink transition">{{ __('Log out') }}</button>
            </form>
          @elseif ($knowsVisitor)
              <a href="{{ route('login') }}" class="hidden sm:inline-block px-5 py-1.5 font-mono text-xs uppercase tracking-[0.2em] text-ink/60 hover:text-ink transition">{{ __('Log in') }}</a>
              @if (Route::has('register') && \App\Models\Setting::get('registration.enabled'))
                  <a href="{{ route('register') }}" class="hidden sm:inline-block px-5 py-2 font-mono text-xs uppercase tracking-[0.2em] text-paper bg-azuki rounded-sm hover:bg-azuki-dark transition">{{ __('Register') }}</a>
              @endif
          @endauth
      </div>
    </div>
  </div>

  <div id="mobile-menu" hidden data-lenis-prevent class="block max-h-[70vh] overflow-y-auto lg:hidden">
    <div class="space-y-1 px-2 pt-2 pb-3">
      @foreach ($primary + $more as $route => [$label, $pattern])
        @php($active = request()->routeIs($pattern))
        <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif class="{{ $mobileLink($active) }}">{{ __($label) }}</a>
      @endforeach

      <div class="mt-2 border-t border-ink/10 pt-2">
        @auth
          <a href="{{ route('dashboard') }}" class="{{ $mobileLink(request()->routeIs('dashboard')) }}">{{ __('Your file') }}</a>
          @if (auth()->user()->isOwner())
            <a href="{{ route('admin.overview') }}" class="block rounded-md px-3 py-2 text-base font-mono text-azuki hover:bg-ink/5">{{ __('Admin') }}</a>
          @endif
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="{{ $mobileLink(false) }} w-full text-left">{{ __('Log out') }}</button>
          </form>
        @elseif ($knowsVisitor)
          <a href="{{ route('login') }}" class="{{ $mobileLink(false) }}">{{ __('Log in') }}</a>
          @if (Route::has('register') && \App\Models\Setting::get('registration.enabled'))
            <a href="{{ route('register') }}" class="{{ $mobileLink(false) }}">{{ __('Register') }}</a>
          @endif
        @endauth
      </div>
    </div>
  </div>

  @if ($knowsVisitor)
    <x-discoveries />
  @endif
</nav>
