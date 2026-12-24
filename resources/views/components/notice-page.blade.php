@props(['code', 'label', 'title', 'message'])

{{-- A page with nothing but a message on it: the site is closed for a while, or something went wrong.
     The slot holds buttons (class "notice-button"). --}}
<x-layouts.site :title="$title" centered>
    <x-glass-panel class="w-full max-w-xl p-6 text-center md:p-10">
        <p class="flex items-center justify-center gap-3 font-mono text-[10px] uppercase tracking-[0.3em] text-ink/70">
            <span class="bg-ink px-1.5 py-0.5 text-paper">{{ $code }}</span>
            <span data-scramble data-scramble-delay="150">{{ __('File') }} // {{ $label }}</span>
            <span class="hud-blink inline-block size-1.5 bg-azuki" aria-hidden="true"></span>
        </p>

        <x-bear class="mx-auto mt-8 w-28" />

        <h1 class="mt-8 font-display text-4xl uppercase leading-none text-ink md:text-5xl">{{ $title }}<span class="text-azuki">.</span></h1>
        <p class="mx-auto mt-6 max-w-sm font-mono text-xs uppercase leading-relaxed tracking-[0.2em] text-ink/60">{{ $message }}</p>

        @if (trim($slot))
            <div class="mt-8 flex flex-wrap justify-center gap-3">{{ $slot }}</div>
        @endif
    </x-glass-panel>
</x-layouts.site>
