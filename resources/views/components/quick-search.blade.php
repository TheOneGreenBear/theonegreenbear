{{-- The quick search box: Ctrl+K, / or the magnifier in the navbar opens it, and
     resources/js/QuickSearch.js fetches the list, fills in the results and handles the keys. --}}
<dialog
    data-search="{{ route('search', absolute: false) }}"
    aria-label="{{ __('Search the site') }}"
    class="mx-auto mt-3 w-[min(42rem,calc(100vw-1.5rem))] border border-ink/50 bg-paper p-0 font-mono text-ink shadow-[0_30px_60px_-20px_rgb(20_20_20/0.6)] backdrop:bg-ink/50 backdrop:backdrop-blur-[2px] md:mt-[12vh]"
>
    <div class="flex max-h-[calc(100dvh-1.5rem)] flex-col md:max-h-[70vh]">
        <label class="flex items-center gap-3 border-b border-ink/15 px-4 focus-within:border-azuki">
            <span class="bg-ink px-1.5 py-0.5 text-[10px] text-paper" aria-hidden="true">//</span>
            <span class="sr-only">{{ __('Search the site') }}</span>
            {{-- 16px text, or iPhones zoom in on the box. --}}
            <input
                type="text"
                role="combobox"
                aria-expanded="true"
                aria-controls="search-results"
                aria-autocomplete="list"
                autocomplete="off"
                autocapitalize="off"
                spellcheck="false"
                enterkeyhint="go"
                placeholder="{{ __('Search the files…') }}"
                class="min-w-0 flex-1 bg-transparent py-4 text-base text-ink outline-none placeholder:text-ink/40"
            >
            <button type="button" data-search-close class="shrink-0 border border-ink/20 px-2 py-1 text-[10px] uppercase tracking-[0.2em] text-ink/60 transition hover:bg-ink hover:text-paper">{{ __('Close') }}</button>
        </label>

        <div id="search-results" role="listbox" aria-label="{{ __('Results') }}" class="flex-1 overflow-y-auto overscroll-contain px-2 pb-2"></div>

        <div class="flex items-center justify-between gap-4 border-t border-ink/15 px-4 py-2 text-[10px] uppercase tracking-[0.2em] text-ink/50">
            <p role="status" data-search-status></p>
            <p class="hidden sm:block" aria-hidden="true">&uarr;&darr; {{ __('move') }} &middot; {{ __('enter') }} {{ __('open') }} &middot; esc {{ __('close') }}</p>
        </div>
    </div>

    <template data-search-group>
        <div role="group">
            <p class="flex items-center gap-3 px-2 pt-4 pb-1 text-[10px] uppercase tracking-[0.3em] text-ink/50">
                <span data-search-name></span>
                <span class="h-px flex-1 bg-ink/10" aria-hidden="true"></span>
                <span data-search-count aria-hidden="true"></span>
            </p>
        </div>
    </template>

    <template data-search-option>
        <a role="option" tabindex="-1" aria-selected="false" class="group flex flex-col gap-0.5 px-2 py-2 aria-selected:bg-ink aria-selected:text-paper sm:flex-row sm:items-baseline sm:justify-between sm:gap-4">
            <span data-search-title class="min-w-0 truncate text-sm"></span>
            <span data-search-detail class="truncate text-[11px] text-ink/50 group-aria-selected:text-paper/60 sm:max-w-[55%] sm:shrink-0"></span>
        </a>
    </template>
</dialog>
