@props(['item', 'saved' => false])

{{-- Small save/unsave form for card grids. Sits beside (not inside) the card's link. Guests are
     sent to log in, since the route requires an account. --}}
<form method="POST" action="{{ route('favourites.toggle', [$item->getMorphClass(), $item->getKey()]) }}" {{ $attributes->merge(['class' => 'absolute top-2 left-2 z-10']) }}>
    @csrf
    <button type="submit" aria-pressed="{{ $saved ? 'true' : 'false' }}"
        title="{{ $saved ? __('Remove from favourites') : __('Save to favourites') }}"
        class="flex size-7 items-center justify-center rounded-sm transition {{ $saved ? 'bg-azuki text-paper' : 'bg-paper/90 text-ink/60 opacity-0 group-hover/card:opacity-100 focus-visible:opacity-100 hover:text-ink' }}">
        <svg class="size-3.5" viewBox="0 0 24 24" fill="{{ $saved ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z"/></svg>
        <span class="sr-only">{{ $saved ? __('Remove :name from favourites', ['name' => $item->favouriteLabel()]) : __('Save :name to favourites', ['name' => $item->favouriteLabel()]) }}</span>
    </button>
</form>
