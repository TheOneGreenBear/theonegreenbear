@php
    $links = [
        ['route' => 'profile.edit', 'label' => __('Profile')],
        ['route' => 'user-password.edit', 'label' => __('Password')],
    ];

    if (Laravel\Fortify\Features::canManageTwoFactorAuthentication()) {
        $links[] = ['route' => 'two-factor.show', 'label' => __('Two-Factor Auth')];
    }

    $links[] = ['route' => 'passkeys.edit', 'label' => __('Passkeys')];
    $links[] = ['route' => 'devices.edit', 'label' => __('Devices')];
    $links[] = ['route' => 'data.edit', 'label' => __('Your data')];
@endphp

<div class="flex items-start gap-10 max-md:flex-col max-md:gap-6">
    <nav class="flex w-full flex-wrap gap-1 md:w-[200px] md:flex-col">
        @foreach ($links as $link)
            @php($active = request()->routeIs($link['route']))
            <a
                href="{{ route($link['route']) }}"
                wire:navigate
                @if ($active) aria-current="page" @endif
                class="shrink-0 rounded-md px-3 py-2 font-mono text-sm uppercase tracking-wider transition {{ $active ? 'bg-ink text-paper' : 'text-ink/70 hover:bg-ink/5 hover:text-ink' }}"
            >{{ $link['label'] }}</a>
        @endforeach
    </nav>

    <div class="w-full flex-1 self-stretch">
        <h2 class="font-mono text-lg uppercase tracking-wider text-ink">{{ $heading ?? '' }}</h2>
        <p class="mt-1 font-mono text-xs text-ink/60">{{ $subheading ?? '' }}</p>

        <div class="mt-6 w-full max-w-lg">
            {{ $slot }}
        </div>
    </div>
</div>
