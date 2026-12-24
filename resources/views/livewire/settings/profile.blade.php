<?php

use App\Livewire\Concerns\ChecksPassword;
use App\Models\User;
use App\Notifications\AccountNotice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.site')] class extends Component {
    use ChecksPassword;

    public string $name = '';
    public string $email = '';
    public string $currentPassword = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id)
            ],
        ]);

        if ($validated['email'] !== $user->email) {
            $this->changeEmail($user, $validated['email']);
        }

        $user->update(['name' => $validated['name']]);

        $this->dispatch('profile-updated', name: $user->name);
    }

    /** Whoever holds the address holds the account, so a new one takes more than being logged in. */
    private function changeEmail(User $user, string $email): void
    {
        $this->checkPassword('currentPassword');

        if ($user->hasVerifiedEmail()) {
            $notice = AccountNotice::emailChanged();
            $oldAddress = Notification::route('mail', $user->email);
            defer(fn () => $oldAddress->notify($notice));
        }

        $user->forceFill(['email' => $email, 'email_verified_at' => null])->save();
        $user->sendEmailVerificationNotification();

        $this->reset('currentPassword');
        Session::flash('status', 'verification-link-sent');
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section class="w-full max-w-5xl">
    <x-glass-panel class="p-6 md:p-10">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        <!-- Profile card -->
        <div class="flex items-center gap-4 rounded-md border border-ink/10 bg-ink/5 p-4">
            <span class="flex size-16 shrink-0 items-center justify-center rounded-full bg-azuki font-mono text-xl text-paper">
                {{ auth()->user()->initials() }}
            </span>

            <div class="min-w-0">
                <p class="truncate font-mono text-lg text-ink">{{ auth()->user()->name }}</p>
                <p class="truncate font-mono text-xs text-ink/60">{{ auth()->user()->email }}</p>
                @if (auth()->user()->created_at)
                    <p class="mt-1 font-mono text-xs text-ink/40">{{ __('Member since :date', ['date' => auth()->user()->created_at->format('F Y')]) }}</p>
                @endif
            </div>
        </div>

        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

            <div>
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                @if (auth()->user()->isOwner())
                    <flux:text class="mt-2 text-xs">{{ __('This address makes you the owner of the site. If you change it here, change SITE_OWNER_EMAIL as well, or you lose the admin area.') }}</flux:text>
                @endif

                {{-- The key makes it start afresh, and so hide again, once a new address has been saved. --}}
                <div wire:key="password-for-{{ md5(auth()->user()->email) }}" x-data x-cloak x-show="$wire.email !== @js(auth()->user()->email)" class="mt-6">
                    <flux:input wire:model="currentPassword" :label="__('Current password')" :description="__('Needed to change your email address. We also let the old address know.')" type="password" autocomplete="current-password" />
                </div>

                @if (! auth()->user()->hasVerifiedEmail())
                    <div>
                        <flux:text class="mt-4">
                            {{ __('Your email address is unverified.') }}

                            <flux:link class="text-sm cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                {{ __('Click here to re-send the verification email.') }}
                            </flux:link>
                        </flux:text>

                        @if (session('status') === 'verification-link-sent')
                            <flux:text class="mt-2 font-medium !text-green-700">
                                {{ __('A new verification link has been sent to your email address.') }}
                            </flux:text>
                        @endif
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit" class="font-mono uppercase tracking-wider" data-test="update-profile-button">
                    {{ __('Save') }}
                </flux:button>

                <x-action-message class="me-3 font-mono text-azuki" on="profile-updated">
                    {{ __('Saved.') }}
                </x-action-message>
            </div>
        </form>

        <livewire:settings.delete-user-form />
    </x-settings.layout>
    </x-glass-panel>
</section>
