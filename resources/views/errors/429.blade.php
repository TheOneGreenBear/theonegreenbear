@php
    $seconds = (int) ($exception->getHeaders()['Retry-After'] ?? 0);
    $wait = match (true) {
        $seconds > 60 => __(':count minutes', ['count' => ceil($seconds / 60)]),
        $seconds > 0 => __('a minute'),
        default => __('a moment'),
    };
@endphp

<x-notice-page code="429" :label="__('Hold position')" :title="__('Too fast')" :message="__('That was a lot of tries in a short time. Wait :time and try again.', ['time' => $wait])">
    <a href="{{ route('home') }}" class="notice-button">{{ __('Home') }}</a>
</x-notice-page>
