<?php

use App\Mail\NewContactMessage;
use App\Models\ContactMessage;
use App\Models\Setting;
use App\Support\VisitorNetwork;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.site', ['description' => 'Questions, ideas or just saying hi. I read everything.'])] #[Title('Contact')] class extends Component {
    public string $name = '';
    public string $email = '';
    public string $subject = '';
    public string $body = '';

    /** Honeypot: hidden from people, so anything typed here came from a bot. */
    public string $website = '';

    /** Cloudflare Turnstile token, set by the widget (see x-turnstile). */
    public string $turnstileToken = '';

    public bool $sent = false;

    public function mount(): void
    {
        if ($user = auth()->user()) {
            $this->name = $user->name;
            $this->email = $user->email;
        }
    }

    public function send(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        if ($this->website !== '') {
            // Pretend it worked so the bot moves on.
            $this->sent = true;

            return;
        }

        // Tokens are single use, so the widget gets a fresh one whatever happens next.
        $this->dispatch('turnstile-reset');
        $this->validate(['turnstileToken' => [new \App\Rules\Turnstile]], [], ['turnstileToken' => __('robot check')]);
        $this->turnstileToken = '';

        $key = 'contact:'.(auth()->id() ?: VisitorNetwork::key(request()));
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('body', __('Too many messages. Please try again in :minutes minutes.', ['minutes' => ceil(RateLimiter::availableIn($key) / 60)]));

            return;
        }

        // Site-wide daily cap, so a flood from many addresses can't bury the inbox.
        if (RateLimiter::tooManyAttempts('contact:site', config('site.limits.contact_messages_per_day'))) {
            $this->addError('body', __('The inbox is full for today. Please try again tomorrow.'));

            return;
        }

        RateLimiter::hit($key, 3600);
        RateLimiter::hit('contact:site', 86400);

        $message = ContactMessage::create($validated + [
            'user_id' => auth()->id(),
            'ip_address' => request()->ip(),
        ]);

        // The admin inbox always has the message; email is a bonus when it's set up, capped per
        // hour so a burst can't flood the owner's mailbox or get the sending account blocked.
        $emailAllowed = RateLimiter::attempt('contact:emails', config('site.limits.contact_emails_per_hour'), fn () => true, 3600);
        if ($emailAllowed && ($to = config('site.contact_email'))) {
            try {
                Mail::to($to)->send(new NewContactMessage($message));
            } catch (\Throwable $e) {
                Log::warning('Contact message email failed', ['id' => $message->id, 'error' => $e->getMessage()]);
            }
        }

        $this->reset('subject', 'body');
        $this->sent = true;
    }

    public function with(): array
    {
        return ['socials' => Setting::get('socials', [])];
    }
}; ?>

<x-glass-panel class="w-full max-w-5xl p-6 md:p-10">
    <x-file-header number="06" :title="__('Contact')" :subtitle="__('Questions, ideas or just saying hi. I read everything.')" />

    <div class="grid gap-10 md:grid-cols-[1fr_16rem]">
        @if ($sent)
            <div class="border border-ink/20 bg-sand p-8 font-mono" role="status">
                <p class="flex items-center gap-3 text-[10px] uppercase tracking-[0.3em] text-ink/60">
                    <span class="hud-blink size-1.5 bg-azuki" aria-hidden="true"></span> {{ __('Transmission received') }}
                </p>
                <p class="mt-4 font-display text-3xl uppercase leading-none text-ink">{{ __('Thanks') }}<span class="text-azuki">.</span></p>
                <p class="mt-4 text-sm text-ink/70">{{ __('Your message is in. I\'ll get back to you as soon as I can.') }}</p>
                <button type="button" wire:click="$set('sent', false)" class="mt-6 border border-ink/20 px-4 py-2 text-xs uppercase tracking-[0.2em] text-ink transition hover:bg-ink hover:text-paper">{{ __('Send another') }}</button>
            </div>
        @else
            <form wire:submit="send" class="space-y-5 font-mono">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="contact-name" class="mb-2 block text-[10px] uppercase tracking-[0.25em] text-ink/60">{{ __('Name') }}</label>
                        <input id="contact-name" type="text" wire:model="name" required maxlength="100" autocomplete="name" class="file-input">
                        @error('name') <p class="mt-1 text-xs text-azuki">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="contact-email" class="mb-2 block text-[10px] uppercase tracking-[0.25em] text-ink/60">{{ __('Email') }}</label>
                        <input id="contact-email" type="email" wire:model="email" required maxlength="255" autocomplete="email" class="file-input">
                        @error('email') <p class="mt-1 text-xs text-azuki">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="contact-subject" class="mb-2 block text-[10px] uppercase tracking-[0.25em] text-ink/60">{{ __('Subject') }}</label>
                    <input id="contact-subject" type="text" wire:model="subject" required maxlength="150" class="file-input">
                    @error('subject') <p class="mt-1 text-xs text-azuki">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="contact-body" class="mb-2 block text-[10px] uppercase tracking-[0.25em] text-ink/60">{{ __('Message') }}</label>
                    <textarea id="contact-body" wire:model="body" required rows="7" maxlength="5000" class="file-input"></textarea>
                    @error('body') <p class="mt-1 text-xs text-azuki">{{ $message }}</p> @enderror
                </div>

                <div class="absolute -left-[9999px]" aria-hidden="true">
                    <label for="contact-website">{{ __('Leave this empty') }}</label>
                    <input id="contact-website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
                </div>

                <div>
                    <x-turnstile wire-model="turnstileToken" />
                    @error('turnstileToken') <p class="mt-1 text-xs text-azuki">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="bg-azuki px-6 py-3 text-xs uppercase tracking-[0.25em] text-paper transition hover:bg-azuki-dark disabled:opacity-60" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="send">{{ __('Send message') }}</span>
                    <span wire:loading wire:target="send">{{ __('Sending...') }}</span>
                </button>

                <p class="text-[11px] leading-relaxed text-ink/60">
                    {{ trans_choice('Your message is only used to reply to you and is deleted after :count month.|Your message is only used to reply to you and is deleted after :count months.', config('site.retention.contact_messages_months'), ['count' => config('site.retention.contact_messages_months')]) }}
                    <a href="{{ route('privacy') }}" class="underline underline-offset-4 hover:text-azuki">{{ __('Privacy notice') }}</a>
                </p>
            </form>
        @endif

        <aside class="space-y-8 font-mono">
            <x-social-links :socials="$socials" heading />

            <div class="border-l-2 border-azuki pl-4 text-xs leading-relaxed text-ink/60">
                <p>{{ __('Want to suggest an anime, game or album instead?') }}</p>
                <a href="{{ route('recommend') }}" class="mt-2 inline-block uppercase tracking-[0.2em] text-azuki underline underline-offset-4">{{ __('Send a recommendation') }}</a>
            </div>

            <div class="border-l-2 border-ink/30 pl-4 text-xs leading-relaxed text-ink/60">
                <p>{{ __('Or leave a note for everyone to see.') }}</p>
                <a href="{{ route('guestbook') }}" class="mt-2 inline-block uppercase tracking-[0.2em] text-ink underline underline-offset-4">{{ __('Sign the guestbook') }}</a>
            </div>
        </aside>
    </div>
</x-glass-panel>
