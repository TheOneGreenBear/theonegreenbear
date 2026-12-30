<?php

use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

/*
 * Comment thread for a post. New comments wait for the owner's approval (the owner's own go live
 * straight away); authors see their pending comments marked as such.
 * Usage: <livewire:comments :item="$post" />
 */
new class extends Component {
    #[Locked]
    public Model $item;

    public string $body = '';

    public function post(): void
    {
        $user = auth()->user();
        abort_unless($user?->hasVerifiedEmail() && Setting::get('comments.enabled'), 403);

        $this->validate(['body' => ['required', 'string', 'min:2', 'max:2000']]);

        $key = 'comment:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('body', __('Slow down a little. Try again in :seconds seconds.', ['seconds' => RateLimiter::availableIn($key)]));

            return;
        }
        RateLimiter::hit($key, 60);

        $this->item->comments()->create([
            'user_id' => $user->id,
            'body' => trim($this->body),
            'approved_at' => $user->isOwner() ? now() : null,
        ]);

        $this->reset('body');
        session()->flash('comment_status', $user->isOwner() ? __('Comment posted.') : __('Thanks! Your comment will appear once it has been approved.'));
    }

    public function delete(int $id): void
    {
        $comment = $this->item->comments()->findOrFail($id);
        abort_unless(auth()->id() === $comment->user_id || auth()->user()?->isOwner(), 403);

        $comment->delete();
    }

    public function with(): array
    {
        return [
            'comments' => $this->item->comments()->visibleTo(auth()->user())->with('user')->oldest()->get(),
            'enabled' => (bool) Setting::get('comments.enabled'),
        ];
    }
}; ?>

<section aria-labelledby="comments-heading">
    <h2 id="comments-heading" class="mb-6 flex items-center gap-3 font-mono text-sm uppercase tracking-wider text-ink">
        {{ __('Comments') }}
        <span class="bg-ink px-1.5 py-0.5 text-[10px] text-paper">{{ str_pad($comments->where('approved_at', '!=', null)->count(), 2, '0', STR_PAD_LEFT) }}</span>
    </h2>

    @if ($comments->isEmpty())
        <p class="font-mono text-xs text-ink/50">{{ __('No comments yet.') }}</p>
    @else
        <ol class="space-y-4">
            @foreach ($comments as $comment)
                <li wire:key="comment-{{ $comment->id }}" class="border-l-2 {{ $comment->isApproved() ? 'border-ink/20' : 'border-dashed border-azuki/60' }} pl-4">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 font-mono text-[10px] uppercase tracking-wider text-ink/50">
                        <span class="text-ink">{{ $comment->user->name }}</span>
                        <x-owner-mark :user="$comment->user" />
                        <time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->diffForHumans() }}</time>
                        @unless ($comment->isApproved())
                            <span class="text-azuki">{{ __('Pending review') }}</span>
                        @endunless
                        @if (auth()->id() === $comment->user_id || auth()->user()?->isOwner())
                            <button type="button" wire:click="delete({{ $comment->id }})" wire:confirm="{{ __('Delete this comment?') }}" class="hover:text-azuki">{{ __('Delete') }}</button>
                        @endif
                    </div>
                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink/80">{{ $comment->body }}</p>
                </li>
            @endforeach
        </ol>
    @endif

    <div class="mt-8">
        @if (session('comment_status'))
            <p class="mb-4 border border-ink/20 bg-sand px-3 py-2 font-mono text-xs text-ink">{{ session('comment_status') }}</p>
        @endif

        @if (! $enabled)
            <p class="font-mono text-xs text-ink/50">{{ __('Comments are closed at the moment.') }}</p>
        @elseif (auth()->check() && ! auth()->user()->hasVerifiedEmail())
            @include('partials.verify-email-prompt')
        @elseif (auth()->check())
            <form wire:submit="post" class="space-y-3">
                <label for="comment-body" class="block font-mono text-[10px] uppercase tracking-[0.25em] text-ink/60">{{ __('Add a comment') }}</label>
                <textarea id="comment-body" wire:model="body" rows="3" maxlength="2000" class="file-input" placeholder="{{ __('Say something nice...') }}"></textarea>
                @error('body') <p class="font-mono text-xs text-azuki">{{ $message }}</p> @enderror
                <button type="submit" class="bg-ink px-4 py-2 font-mono text-xs uppercase tracking-[0.2em] text-paper transition hover:bg-azuki" wire:loading.attr="disabled">{{ __('Post comment') }}</button>
            </form>
        @else
            <p class="font-mono text-xs text-ink/60">
                <a href="{{ route('login') }}" class="text-azuki underline underline-offset-4">{{ __('Log in') }}</a>
                {{ __('or') }}
                <a href="{{ route('register') }}" class="text-azuki underline underline-offset-4">{{ __('register') }}</a>
                {{ __('to join the conversation.') }}
            </p>
        @endif
    </div>
</section>
