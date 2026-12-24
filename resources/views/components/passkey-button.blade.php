@props([
    // The two addresses behind it: one hands out a challenge, the other checks the answer.
    'options',
    'submit',
    // Also offer the passkey in the browser's own list for a field with "webauthn" in its autocomplete.
    'autofill' => false,
])

{{-- "Use a passkey" under a password form. Hidden until resources/js/Passkeys.js finds that this
     browser can do it. --}}
<div data-passkey-area hidden {{ $attributes->merge(['class' => 'flex flex-col gap-4 [&[hidden]]:hidden']) }}>
    <p class="flex items-center gap-4 font-mono text-[10px] uppercase tracking-[0.2em] text-ink/50 before:h-px before:flex-1 before:bg-ink/15 after:h-px after:flex-1 after:bg-ink/15">{{ __('or') }}</p>

    <button
        type="button"
        data-passkey-options="{{ route($options, absolute: false) }}"
        data-passkey-submit="{{ route($submit, absolute: false) }}"
        @if ($autofill) data-passkey-autofill @endif
        class="flex h-10 w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-ink/30 font-mono text-sm uppercase tracking-wider text-ink transition hover:bg-ink hover:text-paper disabled:cursor-wait disabled:opacity-60"
    >
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square" aria-hidden="true"><circle cx="8" cy="8" r="4.5"/><path d="M11.5 11.5 20 20m-4-4 2.5-2.5"/></svg>
        {{ __('Use a passkey') }}
    </button>

    <p role="alert" data-passkey-message class="text-center font-mono text-xs text-azuki empty:hidden"></p>
</div>
