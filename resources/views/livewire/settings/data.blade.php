<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.site')] #[Title('Your data')] class extends Component {
    public function with(): array
    {
        $user = auth()->user();

        return [
            'counts' => [
                __('Comments') => $user->comments()->count(),
                __('Guestbook notes') => $user->guestbookEntries()->count(),
                __('Favourites') => $user->favourites()->count(),
                __('Reactions') => $user->reactions()->count(),
                __('Recommendations') => $user->recommendations()->count(),
                __('Discoveries') => $user->discoveries()->count(),
                __('Contact messages') => $user->contactMessages()->count(),
            ],
        ];
    }
}; ?>

<section class="w-full max-w-5xl">
    <x-glass-panel class="p-6 md:p-10">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Your data')" :subheading="__('Everything this site keeps about you, and how to take it with you or erase it.')">
        <dl class="grid grid-cols-2 gap-px border border-ink/15 bg-ink/15 font-mono sm:grid-cols-3">
            @foreach ($counts as $label => $count)
                <div class="bg-paper px-4 py-3">
                    <dt class="text-[10px] uppercase tracking-[0.2em] text-ink/50">{{ $label }}</dt>
                    <dd class="mt-1 text-xl tabular-nums text-ink">{{ $count }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="mt-6 space-y-3 font-mono">
            <p class="text-xs leading-relaxed text-ink/60">{{ __('The download is a JSON file with your account details and everything above. It can be opened in any text editor or imported elsewhere.') }}</p>
            <a href="{{ route('data.export') }}" class="inline-block bg-azuki px-5 py-3 text-xs uppercase tracking-[0.25em] text-paper transition hover:bg-azuki-dark" data-test="download-data-button">{{ __('Download my data') }}</a>
            <p class="text-xs text-ink/60">
                {{ __('How your data is used is explained in the') }}
                <a href="{{ route('privacy') }}" class="underline underline-offset-4 hover:text-azuki">{{ __('privacy notice') }}</a>.
            </p>
        </div>

        <livewire:settings.delete-user-form />
    </x-settings.layout>
    </x-glass-panel>
</section>
