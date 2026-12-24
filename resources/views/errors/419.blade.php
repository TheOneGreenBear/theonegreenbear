@php
    // Back to the form, unless it was on another site.
    $form = url()->previous(route('home'));
    $form = str_starts_with($form, url('/').'/') ? $form : route('home');
@endphp

<x-notice-page code="419" :label="__('Expired')" :title="__('Out of time')" :message="__('That page had been open for too long, so nothing was sent. Open it again and have another go.')">
    <a href="{{ $form }}" class="notice-button">{{ __('Open it again') }}</a>
</x-notice-page>
