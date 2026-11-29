<?php

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

/*
 * Save / unsave something to the visitor's favourites (shown on their dashboard).
 * Guests are sent to log in. Usage: <livewire:favourite-button :item="$post" />
 */
new class extends Component {
    #[Locked]
    public Model $item;

    public bool $saved = false;

    public bool $compact = false;

    public function mount(): void
    {
        $this->saved = $this->item->isFavouritedBy(auth()->user());
    }

    public function toggle(): void
    {
        $user = auth()->user();

        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->hasVerifiedEmail()) {
            $this->redirectRoute('verification.notice');

            return;
        }

        $existing = $this->item->favourites()->where('user_id', $user->id)->first();

        if ($existing) {
            $existing->delete();
            $this->saved = false;
        } else {
            $this->item->favourites()->create(['user_id' => $user->id]);
            $this->saved = true;
        }
    }
}; ?>

<button type="button" wire:click="toggle" aria-pressed="{{ $saved ? 'true' : 'false' }}"
    title="{{ $saved ? __('Remove from favourites') : __('Save to favourites') }}"
    class="inline-flex items-center gap-1.5 rounded-sm border px-2 py-1 font-mono text-[10px] uppercase tracking-wider transition {{ $saved ? 'border-azuki bg-azuki text-paper hover:bg-azuki-dark' : 'border-ink/20 text-ink/70 hover:bg-ink/5 hover:text-ink' }}">
    <svg class="size-3" viewBox="0 0 24 24" fill="{{ $saved ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z"/></svg>
    @unless ($compact)
        <span>{{ $saved ? __('Saved') : __('Save') }}</span>
    @endunless
    <span class="sr-only" wire:loading>{{ __('Saving') }}</span>
</button>
