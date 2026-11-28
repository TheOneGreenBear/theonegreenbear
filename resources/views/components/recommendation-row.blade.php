@props(['rec'])

{{-- One recommendation as its sender sees it: what, status and the owner's reply. --}}
<div class="flex items-start justify-between gap-3">
    <div class="min-w-0">
        <p class="text-[10px] uppercase tracking-[0.2em] text-ink/50">{{ __($rec->categoryLabel()) }} &middot; {{ $rec->created_at->format('j M Y') }}</p>
        @if ($rec->url)
            <a href="{{ $rec->url }}" target="_blank" rel="noopener nofollow" class="mt-1 block truncate text-sm text-ink underline decoration-ink/20 underline-offset-4 hover:text-azuki">{{ $rec->title }}</a>
        @else
            <p class="mt-1 truncate text-sm text-ink">{{ $rec->title }}</p>
        @endif
    </div>
    <span @class([
        'shrink-0 px-1.5 py-0.5 text-[9px] uppercase tracking-[0.2em]',
        'bg-ink/10 text-ink/70' => $rec->status === 'pending',
        'bg-ink text-paper' => $rec->status === 'considering',
        'bg-azuki text-paper' => $rec->status === 'done',
        'border border-ink/20 text-ink/40' => $rec->status === 'declined',
    ])>{{ __($rec->statusLabel()) }}</span>
</div>

@if ($rec->reply)
    <p class="mt-3 border-l-2 border-azuki pl-3 text-xs leading-relaxed text-ink/70"><span class="uppercase tracking-wider text-ink/40">{{ __('Reply') }}:</span> {{ $rec->reply }}</p>
@endif
