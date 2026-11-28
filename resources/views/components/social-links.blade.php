@props([
    // network => url, from Admin > Site settings.
    'socials' => [],
    'heading' => false,
    // "dark" = ink squares (home hero, About); "light" = translucent squares on the red Connect tile.
    'variant' => 'dark',
])

@php
    $networks = config('site.social_networks');
    $links = collect($socials)->filter()->only(array_keys($networks));
@endphp

@if ($links->isNotEmpty())
    <div {{ $attributes }}>
        @if ($heading)
            <h2 class="mb-3 font-mono text-[10px] uppercase tracking-[0.3em] text-ink/60">{{ __('Elsewhere') }}</h2>
        @endif

        <ul class="flex flex-wrap gap-2">
            @foreach ($links as $network => $url)
                <li>
                    <a href="{{ $url }}" target="_blank" rel="noopener me" aria-label="{{ $networks[$network] }}" title="{{ $networks[$network] }}"
                       class="flex size-10 items-center justify-center font-mono text-[10px] font-bold uppercase transition {{ $variant === 'light' ? 'rounded-sm bg-paper/15 text-paper hover:bg-paper hover:text-azuki' : 'bg-ink text-paper hover:bg-azuki' }}">
                        <x-social-icon :network="$network" class="size-5" />
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endif
