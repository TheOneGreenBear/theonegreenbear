{{--
    Cloudflare Turnstile bot check; renders nothing when Turnstile isn't configured.

    Plain form:  <x-turnstile />                    (posts the token as "cf-turnstile-response")
    Livewire:    <x-turnstile wire-model="turnstileToken" />   (sets that property; re-renders
                 after Livewire swaps the form back in, and resets on a "turnstile-reset" event)

    Cloudflare's script is added from here rather than with a <script> tag, because its "I'm ready"
    callback has to exist first and the site's security policy doesn't allow inline scripts.
--}}
@props(['wireModel' => null])

@if (\App\Rules\Turnstile::enabled())
    <div
        wire:ignore
        {{ $attributes->merge(['class' => 'min-h-[65px]']) }}
        data-turnstile-script="https://challenges.cloudflare.com/turnstile/v0/api.js?onload=tgbTurnstileReady&render=explicit"
        x-data="{ widget: null }"
        x-init="
            const render = () => { widget = turnstile.render($el, {
                sitekey: @js(config('services.turnstile.site_key')),
                theme: 'light',
                @if ($wireModel)
                    callback: (token) => $wire.set(@js($wireModel), token, false),
                    'expired-callback': () => $wire.set(@js($wireModel), '', false),
                @endif
            }) };
            if (window.turnstile) {
                render();
            } else {
                window.addEventListener('turnstile-ready', render, { once: true });
                window.tgbTurnstileReady = () => window.dispatchEvent(new Event('turnstile-ready'));
                document.head.append(Object.assign(document.createElement('script'), { src: $el.dataset.turnstileScript }));
            }
        "
        x-on:turnstile-reset.window="widget !== null && turnstile.reset(widget)"
    ></div>
@endif
