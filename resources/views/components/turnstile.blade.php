{{--
    Cloudflare Turnstile bot check; renders nothing when Turnstile isn't configured.

    Plain form:  <x-turnstile />                    (posts the token as "cf-turnstile-response")
    Livewire:    <x-turnstile wire-model="turnstileToken" />   (sets that property; re-renders
                 after Livewire swaps the form back in, and resets on a "turnstile-reset" event)
--}}
@props(['wireModel' => null])

@if (\App\Rules\Turnstile::enabled())
    @php($siteKey = config('services.turnstile.site_key'))

    @if ($wireModel)
        <div
            wire:ignore
            {{ $attributes->merge(['class' => 'min-h-[65px]']) }}
            x-data="{ widget: null }"
            x-init="
                const render = () => { widget = turnstile.render($el, {
                    sitekey: @js($siteKey),
                    theme: 'light',
                    callback: (token) => $wire.set(@js($wireModel), token, false),
                    'expired-callback': () => $wire.set(@js($wireModel), '', false),
                }) };
                window.turnstile ? render() : window.addEventListener('turnstile-ready', render, { once: true });
            "
            x-on:turnstile-reset.window="widget !== null && turnstile.reset(widget)"
        ></div>
    @else
        <div class="cf-turnstile min-h-[65px]" data-sitekey="{{ $siteKey }}" data-theme="light" {{ $attributes }}></div>
    @endif

    @once
        <script>window.tgbTurnstileReady = () => window.dispatchEvent(new Event('turnstile-ready'));</script>
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?onload=tgbTurnstileReady{{ $wireModel ? '&render=explicit' : '' }}" async defer></script>
    @endonce
@endif
