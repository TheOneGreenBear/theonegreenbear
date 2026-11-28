@props(['title', 'body' => null])

{{-- Dashed placeholder box for a page or section with nothing to show yet. --}}
<div {{ $attributes->merge(['class' => 'rounded-md border border-dashed border-ink/20 p-10 text-center font-mono']) }}>
    <p class="text-ink">{{ $title }}</p>
    @if ($body)
        <p class="mt-2 text-xs text-ink/50">{{ $body }}</p>
    @endif
    {{ $slot }}
</div>
