<?php

use App\Livewire\Concerns\ChecksPassword;
use App\Support\DeviceName;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.site')] #[Title('Devices')] class extends Component {
    use ChecksPassword;

    public string $password = '';

    public function signOutOthers(): void
    {
        $this->checkPassword('password');

        // Ends the other sessions and "remember me" on the other devices, but not on this one.
        Auth::logoutOtherDevices($this->password);
        Auth::user()->sessions()->where('id', '!=', session()->getId())->delete();

        $this->reset('password');
        $this->dispatch('others-signed-out');
    }

    public function with(): array
    {
        return [
            'devices' => Auth::user()->sessions()
                ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->timestamp)
                ->orderByDesc('last_activity')
                ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
                ->map(fn (object $session) => [
                    'name' => DeviceName::from($session->user_agent),
                    'address' => $session->ip_address,
                    'seen' => Carbon::createFromTimestamp($session->last_activity)->diffForHumans(['options' => Carbon::JUST_NOW]),
                    'isThisOne' => $session->id === session()->getId(),
                ]),
        ];
    }
}; ?>

<section class="w-full max-w-5xl">
    <x-glass-panel class="p-6 md:p-10">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Devices')" :subheading="__('Where your account is in use. You get an email when it is used in a new browser.')">
        <ul class="divide-y divide-dashed divide-ink/15 border-y border-ink/15 font-mono">
            @foreach ($devices as $device)
                <li class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 py-4">
                    <p class="text-sm text-ink">
                        {{ $device['name'] }}
                        @if ($device['isThisOne'])
                            <span class="ml-2 bg-ink px-1.5 py-0.5 text-[10px] uppercase tracking-wider text-paper">{{ __('This one') }}</span>
                        @endif
                    </p>
                    <p class="text-xs text-ink/60">{{ $device['address'] }} &middot; {{ $device['seen'] }}</p>
                </li>
            @endforeach
        </ul>

        <form wire:submit="signOutOthers" class="mt-8 space-y-4">
            <p class="font-mono text-xs leading-relaxed text-ink/60">{{ __('Something here that is not yours? Sign out everywhere else, then change your password. This also covers devices that are not in use right now but ticked "Remember me".') }}</p>
            <flux:input wire:model="password" :label="__('Current password')" type="password" required autocomplete="current-password" />
            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit" class="font-mono uppercase tracking-wider">{{ __('Sign out everywhere else') }}</flux:button>
                <x-action-message class="font-mono text-azuki" on="others-signed-out">{{ __('Done.') }}</x-action-message>
            </div>
        </form>
    </x-settings.layout>
    </x-glass-panel>
</section>
