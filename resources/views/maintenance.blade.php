<x-layouts.site :title="__('Back soon')" centered>
    <x-glass-panel class="w-full max-w-xl p-6 text-center md:p-10">
        <p class="flex items-center justify-center gap-3 font-mono text-[10px] uppercase tracking-[0.3em] text-ink/70">
            <span class="bg-ink px-1.5 py-0.5 text-paper">503</span>
            <span>{{ __('File // Restricted') }}</span>
            <span class="hud-blink inline-block size-1.5 bg-azuki" aria-hidden="true"></span>
        </p>

        <img src="{{ asset('img/TheOneGreenBearLogo.png') }}" alt="" class="mx-auto mt-8 w-28">

        <h1 class="mt-8 font-display text-4xl uppercase leading-none text-ink md:text-5xl">{{ __('Back soon') }}<span class="text-azuki">.</span></h1>
        <p class="mx-auto mt-6 max-w-sm font-mono text-xs uppercase leading-relaxed tracking-[0.2em] text-ink/60">{{ $message }}</p>
    </x-glass-panel>
</x-layouts.site>
