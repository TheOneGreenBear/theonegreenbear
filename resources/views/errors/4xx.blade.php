{{-- The rarer refusals, such as opening an address that only takes forms. --}}
<x-notice-page :code="$exception->getStatusCode()" :label="__('Refused')" :title="__('Not like that')" :message="__('This address does not work that way.')">
    <a href="{{ route('home') }}" class="notice-button">{{ __('Home') }}</a>
</x-notice-page>
