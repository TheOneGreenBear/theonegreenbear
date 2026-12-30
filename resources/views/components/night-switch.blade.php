{{-- Night vision (NightSwitch.js): a moon by day, a sun by night. --}}
<button type="button" data-night-switch aria-pressed="false" title="{{ __('Night vision') }}" {{ $attributes->merge(['class' => 'flex shrink-0 cursor-pointer items-center justify-center text-ink/60 transition hover:text-ink focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-azuki']) }}>
    <span class="sr-only">{{ __('Night vision') }}</span>
    <svg class="size-4 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4 8.5 8.5 0 1 0 20 14.5Z"/></svg>
    <svg class="hidden size-4 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1 1M18 18l1 1M5 19l1-1M18 6l1-1"/></svg>
</button>
