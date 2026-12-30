<x-mail::message>
# {{ __('The car needs you') }}

@foreach ($deadlines as $deadline)
- **{{ $deadline->label() }}:** {{ $deadline->due_on->format('j F Y') }} ({{ $deadline->when() }})
@endforeach

{{ __('Once it is sorted, log it or change the date. The reminders for this one stop then.') }}

<x-mail::button :url="$url">
{{ __('Open the car logbook') }}
</x-mail::button>
</x-mail::message>
