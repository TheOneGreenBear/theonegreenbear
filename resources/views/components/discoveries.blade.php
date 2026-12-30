{{-- The slip that appears under the navbar when someone finds one of the site's hidden jokes
     (resources/js/Discoveries.js). Nothing is put on file unless they press the button. Logged-out
     visitors all get the same one, as their pages are stored, and nothing is kept about them. --}}
@php
    $user = auth()->user();
    $member = $user?->hasVerifiedEmail();
    $link = 'inline-block bg-azuki px-3 py-2 text-[10px] uppercase tracking-[0.2em] text-paper transition hover:bg-azuki-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-azuki';
@endphp

<div role="status"
    @if ($member) data-discoveries="{{ route('discoveries.destroy', absolute: false) }}" data-on-file="{{ $user->discoveries()->pluck('name')->implode(' ') }}" @else data-discoveries @endif
    class="absolute inset-x-2 top-full mt-3 sm:left-auto sm:right-4 sm:w-96">
    <template>
        <div class="discovery-slip border border-ink/30 bg-paper p-4 pr-12 font-mono text-ink shadow-[0_20px_40px_-20px_rgb(20_20_20/0.6)]">
            <p class="text-[10px] uppercase tracking-[0.3em] text-ink/60" data-discovery-title>{{ __('The bear saw that') }}</p>
            <button type="button" data-discovery-close class="absolute right-1 top-1 flex size-10 cursor-pointer items-center justify-center text-ink/60 hover:text-ink focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-azuki">
                <span class="sr-only">{{ __('Close') }}</span>
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 5 14 14M19 5 5 19"/></svg>
            </button>

            @if ($member)
                <p class="mt-2 text-xs leading-relaxed" data-discovery-text>{{ __('You found something that was not in any menu.') }}</p>
                <p class="mt-2 text-xs leading-relaxed text-azuki" data-discovery-raised hidden></p>
                <div class="mt-3">
                    <form method="POST" data-discovery-form>
                        @csrf
                        <button type="submit" class="{{ $link }} cursor-pointer">{{ __('Put it on file') }}</button>
                    </form>
                    <a href="{{ route('dashboard', $user->isOwner() ? ['own' => 1] : []) }}#clearance" class="{{ $link }}" data-discovery-file hidden>{{ __('Your file') }}</a>
                </div>
            @elseif ($user)
                <p class="mt-2 text-xs leading-relaxed">{{ __('It would like to write it down, but first it wants to know that your email address is yours.') }}</p>
                <p class="mt-3"><a href="{{ route('verification.notice') }}" class="{{ $link }}">{{ __('Confirm it') }}</a></p>
            @else
                <p class="mt-2 text-xs leading-relaxed">{{ __('It has nowhere to write it down: you are not on file.') }}</p>
                <p class="mt-3">
                    @if (Route::has('register') && \App\Models\Setting::get('registration.enabled'))
                        <a href="{{ route('register') }}" class="{{ $link }}">{{ __('Open a file') }}</a>
                    @else
                        <a href="{{ route('login') }}" class="{{ $link }}">{{ __('Log in') }}</a>
                    @endif
                </p>
            @endif
        </div>
    </template>
</div>
