{{-- Pagination in the site style: mono, uppercase, ink squares. Works for full-page links and Livewire. --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination') }}" class="flex items-center justify-between gap-4 font-mono text-[10px] uppercase tracking-[0.2em]">
        @if ($paginator->onFirstPage())
            <span class="px-3 py-2 text-ink/30">&larr; {{ __('Newer') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="border border-ink/20 px-3 py-2 text-ink transition hover:bg-ink hover:text-paper">&larr; {{ __('Newer') }}</a>
        @endif

        <span class="text-ink/50">{{ __('Page :current of :last', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="border border-ink/20 px-3 py-2 text-ink transition hover:bg-ink hover:text-paper">{{ __('Older') }} &rarr;</a>
        @else
            <span class="px-3 py-2 text-ink/30">{{ __('Older') }} &rarr;</span>
        @endif
    </nav>
@endif
