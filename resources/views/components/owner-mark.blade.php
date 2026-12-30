@props(['user'])

{{-- Next to the site owner's name, so a namesake can't pass for them: names are free to choose,
     this isn't. Screen readers announce it as an image, which text in a name can't copy either. --}}
@if ($user->isOwner())
    <span role="img" aria-label="{{ __('Site owner') }}" class="bg-azuki px-1.5 py-1 text-[9px] leading-none tracking-[0.2em] text-paper">{{ __('The bear') }}</span>
@endif
