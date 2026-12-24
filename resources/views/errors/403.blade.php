<x-notice-page code="403" :label="__('Classified')" :title="__('No clearance')" :message="__('This file is not open to you. The bear checked twice.')">
    <a href="{{ route('home') }}" class="notice-button">{{ __('Home') }}</a>
    @guest
        <a href="{{ route('login') }}" class="notice-button">{{ __('Log in') }}</a>
    @endguest
</x-notice-page>
