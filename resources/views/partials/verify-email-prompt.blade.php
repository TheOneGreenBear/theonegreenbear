{{-- Shown instead of a posting form to logged-in visitors who haven't confirmed their email yet. --}}
<p class="font-mono text-xs leading-relaxed text-ink/60">
    {{ __('Confirm your email address first: check your inbox for the link, or') }}
    <a href="{{ route('verification.notice') }}" class="text-azuki underline underline-offset-4">{{ __('send it again') }}</a>.
</p>
