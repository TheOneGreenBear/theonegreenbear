<?php

use App\Models\Reaction;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

/*
 * A row of reaction toggles with counts. Guests see the counts and are sent to log in on click.
 * Usage: <livewire:reactions :item="$post" />
 */
new class extends Component {
    #[Locked]
    public Model $item;

    /** @var array<string, int> */
    public array $counts = [];

    /** @var list<string> */
    public array $mine = [];

    public function mount(): void
    {
        $this->refreshCounts();
    }

    public function react(string $type): void
    {
        abort_unless(array_key_exists($type, Reaction::TYPES), 422);

        $user = auth()->user();

        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->hasVerifiedEmail()) {
            $this->redirectRoute('verification.notice');

            return;
        }

        $existing = $this->item->reactions()->where(['user_id' => $user->id, 'type' => $type])->first();

        $existing ? $existing->delete() : $this->item->reactions()->create(['user_id' => $user->id, 'type' => $type]);

        $this->refreshCounts();
    }

    private function refreshCounts(): void
    {
        $this->counts = $this->item->reactionCounts();
        $this->mine = auth()->check()
            ? $this->item->reactions()->where('user_id', auth()->id())->pluck('type')->all()
            : [];
    }
}; ?>

<div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('Reactions') }}">
    @foreach (\App\Models\Reaction::TYPES as $type => [$symbol, $label])
        @php($active = in_array($type, $mine, true))
        <button type="button" wire:click="react('{{ $type }}')" aria-pressed="{{ $active ? 'true' : 'false' }}" title="{{ __($label) }}"
            class="inline-flex items-center gap-2 rounded-sm border px-3 py-1.5 font-mono text-xs transition {{ $active ? 'border-ink bg-ink text-paper' : 'border-ink/20 text-ink/70 hover:border-ink/50 hover:text-ink' }}">
            <span aria-hidden="true">{{ $symbol }}</span>
            <span class="sr-only">{{ __($label) }}</span>
            <span class="{{ $active ? 'text-paper/70' : 'text-ink/40' }}">{{ $counts[$type] ?? 0 }}</span>
        </button>
    @endforeach
</div>
