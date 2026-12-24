<x-notice-page code="404" :label="__('Not found')" :title="__('Nothing on file')" :message="__('There is no page here. It may have moved, been shredded, or been eaten by the bear.')">
    <button type="button" data-search-open class="notice-button">{{ __('Search the files') }}</button>
    <a href="{{ route('home') }}" class="notice-button">{{ __('Home') }}</a>
</x-notice-page>
