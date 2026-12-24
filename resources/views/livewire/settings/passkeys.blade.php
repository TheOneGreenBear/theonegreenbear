<?php

use App\Support\DeviceName;
use Illuminate\Support\Carbon;
use Laravel\Passkeys\Actions\DeletePasskey;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.site')] #[Title('Passkeys')] class extends Component {
    public function remove(int $id, DeletePasskey $delete): void
    {
        $user = auth()->user();

        $delete($user, $user->passkeys()->findOrFail($id));
    }

    public function with(): array
    {
        return [
            'passkeys' => auth()->user()->passkeys()->latest('id')->get(),
            'suggestedName' => DeviceName::from(request()->userAgent()),
        ];
    }
}; ?>

<section class="w-full max-w-5xl">
    <x-glass-panel class="p-6 md:p-10">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Passkeys')" :subheading="__('Log in with your fingerprint, your face or a security key. There is nothing to remember and nothing a fake site could steal.')">
        @if ($passkeys->isEmpty())
            <x-empty-state :title="__('No passkeys yet.')" :body="__('Your password keeps working after you add one.')" />
        @else
            <ul class="divide-y divide-dashed divide-ink/15 border-y border-ink/15 font-mono">
                @foreach ($passkeys as $passkey)
                    <li wire:key="passkey-{{ $passkey->id }}" class="flex items-center justify-between gap-4 py-4">
                        <div class="min-w-0">
                            <p class="truncate text-sm text-ink">{{ $passkey->name }}</p>
                            <p class="mt-1 text-xs text-ink/60">
                                @if ($passkey->authenticator && $passkey->authenticator !== $passkey->name) {{ $passkey->authenticator }} &middot; @endif
                                {{ __('Added :date', ['date' => $passkey->created_at->format('j M Y')]) }} &middot;
                                {{ $passkey->last_used_at ? __('last used :time', ['time' => $passkey->last_used_at->diffForHumans(['options' => Carbon::JUST_NOW])]) : __('not used yet') }}
                            </p>
                        </div>
                        <flux:button size="sm" variant="ghost" wire:click="remove({{ $passkey->id }})" wire:confirm="{{ __('Remove this passkey? You will not be able to log in with it any more.') }}">{{ __('Remove') }}</flux:button>
                    </li>
                @endforeach
            </ul>
        @endif

        <form
            data-passkey-area
            hidden
            data-passkey-options="{{ route('passkey.registration-options', absolute: false) }}"
            data-passkey-submit="{{ route('passkey.store', absolute: false) }}"
            class="mt-8 space-y-4 [&[hidden]]:hidden"
            wire:ignore
        >
            <flux:input name="name" :label="__('Name for a new passkey')" :description="__('So you can tell them apart later.')" :value="$suggestedName" required maxlength="100" />
            <flux:button variant="primary" type="submit" class="font-mono uppercase tracking-wider">{{ __('Add a passkey') }}</flux:button>
            <p role="alert" data-passkey-message class="font-mono text-xs text-azuki empty:hidden"></p>
        </form>
    </x-settings.layout>
    </x-glass-panel>
</section>
