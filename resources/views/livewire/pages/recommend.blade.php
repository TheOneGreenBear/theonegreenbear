<?php

use App\Models\Recommendation;
use App\Models\Setting;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.site', ['description' => 'Something I should watch, play or listen to? Send it over.'])] #[Title('Recommend something')] class extends Component {
    public string $category = 'anime';
    public string $title = '';
    public string $url = '';
    public string $note = '';

    public function suggest(): void
    {
        abort_unless(Setting::get('recommendations.enabled'), 403);

        $validated = $this->validate([
            'category' => ['required', Rule::in(array_keys(Recommendation::CATEGORIES))],
            'title' => ['required', 'string', 'max:150'],
            'url' => ['nullable', 'url:http,https', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $key = 'recommend:'.auth()->id();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('title', __('That\'s a lot of recommendations for one day. Try again tomorrow.'));

            return;
        }
        RateLimiter::hit($key, 86400);

        auth()->user()->recommendations()->create($validated + ['status' => 'pending']);

        $this->reset('title', 'url', 'note');
        session()->flash('recommend_status', __('Thanks! I\'ll take a look.'));
    }

    public function withdraw(int $id): void
    {
        auth()->user()->recommendations()->where('status', 'pending')->findOrFail($id)->delete();
    }

    public function with(): array
    {
        return [
            'mine' => auth()->user()->recommendations()->latest()->get(),
            'enabled' => (bool) Setting::get('recommendations.enabled'),
        ];
    }
}; ?>

<x-glass-panel class="w-full max-w-5xl p-6 md:p-10">
    <x-file-header number="10" :title="__('Recommend')" :subtitle="__('Something I should watch, play or listen to? Send it over.')" />

    <div class="grid gap-10 md:grid-cols-2">
        <div>
            @if (session('recommend_status'))
                <p class="mb-4 border border-ink/20 bg-sand px-3 py-2 font-mono text-xs text-ink" role="status">{{ session('recommend_status') }}</p>
            @endif

            @if (! $enabled)
                <p class="font-mono text-xs text-ink/50">{{ __('Recommendations are closed at the moment.') }}</p>
            @else
                <form wire:submit="suggest" class="space-y-5 font-mono">
                    <fieldset>
                        <legend class="mb-2 text-[10px] uppercase tracking-[0.25em] text-ink/60">{{ __('Type') }}</legend>
                        <div class="flex flex-wrap gap-1">
                            @foreach (\App\Models\Recommendation::CATEGORIES as $value => $label)
                                <label class="cursor-pointer">
                                    <input type="radio" wire:model.live="category" value="{{ $value }}" class="peer sr-only">
                                    <span class="block border border-ink/20 px-3 py-2 text-xs uppercase tracking-wider text-ink/70 transition peer-checked:border-ink peer-checked:bg-ink peer-checked:text-paper peer-focus-visible:ring-2 peer-focus-visible:ring-azuki hover:text-ink">{{ __($label) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div>
                        <label for="rec-title" class="mb-2 block text-[10px] uppercase tracking-[0.25em] text-ink/60">{{ __('Title') }}</label>
                        <input id="rec-title" type="text" wire:model="title" required maxlength="150" class="file-input">
                        @error('title') <p class="mt-1 text-xs text-azuki">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="rec-url" class="mb-2 block text-[10px] uppercase tracking-[0.25em] text-ink/60">{{ __('Link (optional)') }}</label>
                        <input id="rec-url" type="url" wire:model="url" maxlength="255" placeholder="https://" class="file-input">
                        @error('url') <p class="mt-1 text-xs text-azuki">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="rec-note" class="mb-2 block text-[10px] uppercase tracking-[0.25em] text-ink/60">{{ __('Why should I check it out? (optional)') }}</label>
                        <textarea id="rec-note" wire:model="note" rows="4" maxlength="1000" class="file-input"></textarea>
                        @error('note') <p class="mt-1 text-xs text-azuki">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="bg-azuki px-6 py-3 text-xs uppercase tracking-[0.25em] text-paper transition hover:bg-azuki-dark" wire:loading.attr="disabled">{{ __('Send recommendation') }}</button>
                </form>
            @endif
        </div>

        <section aria-labelledby="mine-heading">
            <h2 id="mine-heading" class="mb-4 font-mono text-sm uppercase tracking-wider text-ink">{{ __('Your recommendations') }}</h2>

            @if ($mine->isEmpty())
                <p class="font-mono text-xs text-ink/50">{{ __('Nothing sent yet.') }}</p>
            @else
                <ul class="space-y-3">
                    @foreach ($mine as $rec)
                        <li wire:key="rec-{{ $rec->id }}" class="border border-ink/10 bg-sand p-4 font-mono">
                            <x-recommendation-row :rec="$rec" />
                            @if ($rec->status === 'pending')
                                <button type="button" wire:click="withdraw({{ $rec->id }})" wire:confirm="{{ __('Withdraw this recommendation?') }}" class="mt-2 text-[10px] uppercase tracking-wider text-ink/50 hover:text-azuki">{{ __('Withdraw') }}</button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-glass-panel>
