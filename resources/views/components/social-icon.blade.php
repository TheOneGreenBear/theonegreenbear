@props(['network'])

{{-- Icon for a social network: the site's own logo images where it has them, inline marks for a
     few others, and short letters for the rest so every network still gets a square. --}}
@switch ($network)
    @case('discord')
        <img src="{{ asset('img/discord-96.webp') }}" alt="" {{ $attributes }}>
        @break
    @case('steam')
        {{-- White on a black square, so it has to turn around with the square it sits in. --}}
        <img src="{{ asset('img/steam-96.webp') }}" alt="" {{ $attributes->class('dark:invert') }}>
        @break
    @case('twitch')
        <img src="{{ asset('img/TwitchLogo.png') }}" alt="" {{ $attributes }}>
        @break
    @case('github')
        <svg {{ $attributes }} fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 .3a12 12 0 0 0-3.8 23.4c.6.1.8-.3.8-.6v-2c-3.3.7-4-1.6-4-1.6-.6-1.4-1.4-1.8-1.4-1.8-1-.7.1-.7.1-.7 1.2.1 1.8 1.2 1.8 1.2 1 1.8 2.8 1.3 3.5 1 0-.8.4-1.3.7-1.6-2.7-.3-5.5-1.3-5.5-6 0-1.2.5-2.3 1.3-3.1-.2-.4-.6-1.6 0-3.2 0 0 1-.3 3.4 1.2a11.5 11.5 0 0 1 6 0c2.3-1.5 3.3-1.2 3.3-1.2.6 1.6.2 2.8.1 3.2.8.8 1.3 1.9 1.3 3.2 0 4.6-2.8 5.6-5.5 5.9.5.4.9 1.1.9 2.2v3.3c0 .3.1.7.8.6A12 12 0 0 0 12 .3"/></svg>
        @break
    @case('x')
        <svg {{ $attributes }} fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
        @break
    @case('youtube')
        <svg {{ $attributes }} fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6z"/></svg>
        @break
    @case('spotify')
        <svg {{ $attributes }} fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M7 9.5c3.5-1 7.5-.6 10.5 1M7.5 12.8c3-.8 6-.4 8.5 1M8 16c2.3-.6 4.6-.3 6.5.8"/></svg>
        @break
    @default
        <span {{ $attributes->merge(['class' => 'flex items-center justify-center']) }} aria-hidden="true">{{ match ($network) {
            'myanimelist' => 'MAL',
            'instagram' => 'IG',
            'linkedin' => 'in',
            default => strtoupper(substr($network, 0, 2)),
        } }}</span>
@endswitch
