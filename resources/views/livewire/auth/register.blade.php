<x-layouts.auth>
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Create an account')" :description="__('Enter your details below to create your account')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-6">
            @csrf

            <!-- Name -->
            <flux:input
                name="name"
                :label="__('Name')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('Full name')"
            />

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="email@example.com"
            />

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Password')"
                viewable
            />

            <!-- Confirm Password -->
            <flux:input
                name="password_confirmation"
                :label="__('Confirm password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Confirm password')"
                viewable
            />

            <div>
                <x-turnstile />
                @error('cf-turnstile-response') <p class="mt-1 font-mono text-xs text-azuki">{{ $message }}</p> @enderror
            </div>

            <flux:button type="submit" variant="primary" class="w-full font-mono uppercase tracking-wider" data-test="register-user-button">
                {{ __('Create account') }}
            </flux:button>

            <p class="text-center font-mono text-[11px] leading-relaxed text-ink/60">
                {{ __('Your name and email are only used to run your account. See the') }}
                <a href="{{ route('privacy') }}" class="underline underline-offset-4 hover:text-azuki">{{ __('privacy notice') }}</a>.
            </p>
        </form>

        <div class="space-x-1 text-center font-mono text-xs text-ink/60 rtl:space-x-reverse">
            <span>{{ __('Already have an account?') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('Log in') }}</flux:link>
        </div>
    </div>
</x-layouts.auth>
