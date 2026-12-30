<?php

use App\Models\GuestbookEntry;
use App\Models\Setting;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.site', ['description' => 'Leave a note. Say hi, share a rec, sign your name.'])] #[Title('Guestbook')] class extends Component {
    use WithPagination;

    public string $body = '';

    public function sign(): void
    {
        $user = auth()->user();
        abort_unless($user?->hasVerifiedEmail() && Setting::get('guestbook.enabled'), 403);

        $this->validate(['body' => ['required', 'string', 'min:2', 'max:500']]);

        $key = 'guestbook:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('body', __('You\'ve signed a few times already. Try again later.'));

            return;
        }
        RateLimiter::hit($key, 3600);

        GuestbookEntry::create([
            'user_id' => $user->id,
            'body' => trim($this->body),
            'approved_at' => $user->isOwner() ? now() : null,
        ]);

        $this->reset('body');
        $this->resetPage();
        session()->flash('guestbook_status', $user->isOwner() ? __('Signed.') : __('Thanks for signing! Your note will appear once it has been approved.'));
    }

    public function delete(int $id): void
    {
        $entry = GuestbookEntry::findOrFail($id);
        abort_unless(auth()->id() === $entry->user_id || auth()->user()?->isOwner(), 403);

        $entry->delete();
    }

    public function with(): array
    {
        return [
            'entries' => GuestbookEntry::visibleTo(auth()->user())
                ->with('user')
                ->orderByDesc('is_pinned')
                ->latest()
                ->paginate(12),
            'total' => GuestbookEntry::approved()->count(),
            'enabled' => (bool) Setting::get('guestbook.enabled'),
        ];
    }
}; ?>

<x-glass-panel class="w-full max-w-6xl p-6 md:p-10">
    <x-file-header number="09" :title="__('Guestbook')" :subtitle="__('Leave a note. Say hi, share a rec, sign your name.')"
        :stats="$total ? [__('Signatures') => number_format($total)] : []" />

    <div class="grid gap-10 lg:grid-cols-[20rem_1fr]">
        <aside>
            @if (session('guestbook_status'))
                <p class="mb-4 border border-ink/20 bg-sand px-3 py-2 font-mono text-xs text-ink" role="status">{{ session('guestbook_status') }}</p>
            @endif

            @if (! $enabled)
                <p class="font-mono text-xs text-ink/50">{{ __('The guestbook is closed at the moment.') }}</p>
            @elseif (auth()->check() && ! auth()->user()->hasVerifiedEmail())
                @include('partials.verify-email-prompt')
            @elseif (auth()->check())
                <form wire:submit="sign" class="space-y-3 font-mono">
                    <label for="guestbook-body" class="block text-[10px] uppercase tracking-[0.25em] text-ink/60">{{ __('Signing as :name', ['name' => auth()->user()->name]) }}</label>
                    <textarea id="guestbook-body" wire:model="body" rows="4" maxlength="500" class="file-input" placeholder="{{ __('Your note...') }}"></textarea>
                    @error('body') <p class="text-xs text-azuki">{{ $message }}</p> @enderror
                    <button type="submit" class="w-full bg-azuki px-4 py-3 text-xs uppercase tracking-[0.25em] text-paper transition hover:bg-azuki-dark" wire:loading.attr="disabled">{{ __('Sign the guestbook') }}</button>
                </form>
            @else
                <div class="border border-dashed border-ink/20 p-5 font-mono text-xs leading-relaxed text-ink/60">
                    <p>{{ __('You need an account to sign. The bear will open a file on you, and your clearance is for your eyes only.') }}</p>
                    <div class="mt-4 flex gap-2 uppercase tracking-[0.2em]">
                        <a href="{{ route('login') }}" class="border border-ink/20 px-3 py-2 text-ink transition hover:bg-ink hover:text-paper">{{ __('Log in') }}</a>
                        <a href="{{ route('register') }}" class="bg-azuki px-3 py-2 text-paper transition hover:bg-azuki-dark">{{ __('Register') }}</a>
                    </div>
                </div>
            @endif
        </aside>

        <section aria-label="{{ __('Signatures') }}">
            @if ($entries->isEmpty())
                <x-empty-state :title="__('No signatures yet.')" :body="__('Be the first to sign.')" />
            @else
                <ol class="grid gap-4 sm:grid-cols-2">
                    @foreach ($entries as $entry)
                        <li wire:key="entry-{{ $entry->id }}" class="relative flex flex-col border {{ $entry->isApproved() ? 'border-ink/10 bg-sand' : 'border-dashed border-azuki/60 bg-sand/50' }} p-5 font-mono">
                            @if ($entry->is_pinned)
                                <span class="absolute -top-2 right-4 bg-azuki px-1.5 py-0.5 text-[9px] uppercase tracking-[0.2em] text-paper">{{ __('Pinned') }}</span>
                            @endif
                            <p class="flex-1 whitespace-pre-line text-sm leading-relaxed text-ink/80">&ldquo;{{ $entry->body }}&rdquo;</p>
                            <div class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-dashed border-ink/15 pt-3 text-[10px] uppercase tracking-wider text-ink/50">
                                <span class="text-ink">{{ $entry->user->name }}</span>
                                <x-owner-mark :user="$entry->user" />
                                <time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->format('j M Y') }}</time>
                                @unless ($entry->isApproved())
                                    <span class="text-azuki">{{ __('Pending review') }}</span>
                                @endunless
                                @if (auth()->id() === $entry->user_id || auth()->user()?->isOwner())
                                    <button type="button" wire:click="delete({{ $entry->id }})" wire:confirm="{{ __('Remove this note?') }}" class="ml-auto hover:text-azuki">{{ __('Remove') }}</button>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>

                <div class="mt-8">{{ $entries->links('partials.pagination') }}</div>
            @endif
        </section>
    </div>
</x-glass-panel>
