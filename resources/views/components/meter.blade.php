@props([
    'label',
    // How full it is, in percent.
    'value',
    // The figure to show, when that isn't the percentage.
    'figure' => null,
    'full' => false,
    'warning' => null,
])

{{-- A row of a meter list; goes inside a <dl>. --}}
<div {{ $attributes }}>
    <div class="flex items-baseline justify-between gap-3 text-xs">
        <dt class="text-ink/70">{{ $label }}</dt>
        <dd class="text-ink">{{ $figure ?? $value.'%' }}@if ($full) <span class="text-azuki">&#9650; {{ $warning ?? __('nearly full') }}</span>@endif</dd>
    </div>
    <div class="mt-2 h-2 {{ $full ? 'bg-azuki/20' : 'bg-ink/12' }}" role="meter" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $value }}" @if ($figure) aria-valuetext="{{ $figure }}" @endif>
        <div class="h-2 {{ $full ? 'bg-azuki' : 'bg-ink' }}" style="width: {{ $value }}%"></div>
    </div>
</div>
