<x-mail::message>
# New message: {{ $contactMessage->subject }}

**From:** {{ $contactMessage->name }} ({{ $contactMessage->email }})

<p>{{ $contactMessage->bodyAsHtml() }}</p>

<x-mail::button :url="route('admin.messages')">
Open the inbox
</x-mail::button>

Reply to this email to answer {{ $contactMessage->name }} directly.
</x-mail::message>
