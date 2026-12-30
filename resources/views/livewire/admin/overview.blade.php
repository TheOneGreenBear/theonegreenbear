<?php

use App\Actions\Sync\SiteSync;
use App\Models\CarDeadline;
use App\Models\Comment;
use App\Models\ContactMessage;
use App\Models\GuestbookEntry;
use App\Models\Post;
use App\Models\Recommendation;
use App\Models\Setting;
use App\Models\SyncRun;
use App\Models\User;
use App\Models\Workout;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app')] #[Title('Admin')] class extends Component {
    use \App\Livewire\Concerns\OwnerOnly;

    public function with(): array
    {
        return [
            'stats' => [
                ['label' => __('Published posts'), 'value' => Post::published()->count(), 'href' => route('admin.posts.index')],
                ['label' => __('Users'), 'value' => User::count(), 'href' => route('admin.users')],
                ['label' => __('Post views'), 'value' => Post::sum('views'), 'href' => route('admin.posts.index')],
                ['label' => __('Workouts this month'), 'value' => Workout::where('performed_on', '>=', now()->startOfMonth())->count(), 'href' => route('admin.gym')],
            ],
            'todo' => array_filter([
                ['count' => Comment::pending()->count(), 'label' => __('comments to review'), 'href' => route('admin.moderation')],
                ['count' => GuestbookEntry::pending()->count(), 'label' => __('guestbook notes to review'), 'href' => route('admin.moderation', ['tab' => 'guestbook'])],
                ['count' => Recommendation::where('status', 'pending')->count(), 'label' => __('new recommendations'), 'href' => route('admin.recommendations')],
                ['count' => ContactMessage::unread()->count(), 'label' => __('unread messages'), 'href' => route('admin.messages')],
                ['count' => CarDeadline::near()->count(), 'label' => __('car dates coming up or gone by'), 'href' => route('admin.garage')],
                ['count' => collect(SiteSync::providers())->filter(fn (string $provider) => SyncRun::latestFor($provider)?->failed())->count(), 'label' => __('failing syncs'), 'href' => route('admin.integrations')],
            ], fn ($item) => $item['count'] > 0),
            'drafts' => Post::whereNull('published_at')->orWhere('published_at', '>', now())->latest('updated_at')->limit(5)->get(),
            'newUsers' => User::latest()->limit(5)->get(),
            'messages' => ContactMessage::latest()->limit(5)->get(),
            'maintenance' => (bool) Setting::get('maintenance.enabled'),
            'checks' => $this->securityChecks(),
        ];
    }

    /**
     * Things that leave the site or its visitors' data exposed, worded as what to do.
     *
     * @return list<array{label: string, href: ?string}>
     */
    private function securityChecks(): array
    {
        $live = app()->isProduction();

        return array_values(array_filter([
            $live && config('app.debug') ? ['label' => __('Debug mode is on. Set APP_DEBUG=false on the live site: error pages can show your configuration.'), 'href' => null] : null,
            $live && ! str_starts_with((string) config('app.url'), 'https://') ? ['label' => __('APP_URL is not https://. Serve the site over HTTPS and update APP_URL.'), 'href' => null] : null,
            \Laravel\Fortify\Features::canManageTwoFactorAuthentication() && ! auth()->user()->two_factor_confirmed_at
                ? ['label' => __('Turn on two-factor authentication for your account. It guards everyone\'s data.'), 'href' => route('two-factor.show')] : null,
            blank(Setting::get('privacy.controller')) ? ['label' => __('Fill in the privacy notice: who runs the site.'), 'href' => route('admin.settings')] : null,
        ]));
    }
}; ?>

<div class="flex w-full flex-col gap-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Overview') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Everything that needs you, in one place.') }}</flux:text>
        </div>
        <div class="flex gap-2">
            <flux:button :href="route('admin.posts.create')" variant="primary" icon="plus" wire:navigate>{{ __('New post') }}</flux:button>
            <flux:button :href="route('admin.gym')" icon="bolt" wire:navigate>{{ __('Log workout') }}</flux:button>
        </div>
    </div>

    @if ($maintenance)
        <flux:callout variant="warning" icon="exclamation-triangle" :heading="__('Maintenance mode is on. Visitors see the holding page.')">
            <x-slot name="actions">
                <flux:button size="sm" :href="route('admin.settings')" wire:navigate>{{ __('Site settings') }}</flux:button>
            </x-slot>
        </flux:callout>
    @endif

    @if ($checks)
        <flux:callout variant="danger" icon="shield-exclamation" :heading="__('Security & privacy')">
            <flux:callout.text>
                <ul class="mt-1 list-disc space-y-1 ps-5">
                    @foreach ($checks as $check)
                        <li>
                            @if ($check['href'])
                                <a href="{{ $check['href'] }}" wire:navigate class="underline underline-offset-2">{{ $check['label'] }}</a>
                            @else
                                {{ $check['label'] }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            </flux:callout.text>
        </flux:callout>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($stats as $stat)
            <a href="{{ $stat['href'] }}" wire:navigate class="rounded-xl border border-zinc-200 p-5 transition hover:border-zinc-400 dark:border-zinc-700 dark:hover:border-zinc-500">
                <flux:text size="sm">{{ $stat['label'] }}</flux:text>
                <p class="mt-2 text-3xl font-semibold tabular-nums">{{ number_format($stat['value']) }}</p>
            </a>
        @endforeach
    </div>

    <section class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <flux:heading size="lg" level="2">{{ __('To do') }}</flux:heading>
        @if (empty($todo))
            <flux:text class="mt-3">{{ __('All clear. Nothing waiting on you.') }}</flux:text>
        @else
            <ul class="mt-3 divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($todo as $item)
                    <li>
                        <a href="{{ $item['href'] }}" wire:navigate class="flex items-center justify-between gap-3 py-3 text-sm hover:text-zinc-950 dark:hover:text-white">
                            <span><span class="font-semibold tabular-nums">{{ $item['count'] }}</span> {{ $item['label'] }}</span>
                            <flux:icon.chevron-right variant="micro" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <div class="grid gap-4 lg:grid-cols-3">
        <section class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:heading size="lg" level="2">{{ __('Drafts & scheduled') }}</flux:heading>
            @forelse ($drafts as $post)
                <a href="{{ route('admin.posts.edit', $post) }}" wire:navigate class="mt-3 flex items-center justify-between gap-2 text-sm">
                    <span class="truncate">{{ $post->title }}</span>
                    <flux:badge size="sm" :color="$post->status() === 'scheduled' ? 'yellow' : 'zinc'">{{ ucfirst($post->status()) }}</flux:badge>
                </a>
            @empty
                <flux:text class="mt-3">{{ __('No drafts.') }}</flux:text>
            @endforelse
        </section>

        <section class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:heading size="lg" level="2">{{ __('Newest users') }}</flux:heading>
            @foreach ($newUsers as $user)
                <div class="mt-3 flex items-center justify-between gap-2 text-sm">
                    <span class="truncate">{{ $user->name }}</span>
                    <flux:text size="sm">{{ $user->created_at->diffForHumans() }}</flux:text>
                </div>
            @endforeach
        </section>

        <section class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:heading size="lg" level="2">{{ __('Latest messages') }}</flux:heading>
            @forelse ($messages as $message)
                <a href="{{ route('admin.messages', ['open' => $message->id]) }}" wire:navigate class="mt-3 flex items-center justify-between gap-2 text-sm">
                    <span class="truncate {{ $message->read_at ? '' : 'font-semibold' }}">{{ $message->subject }}</span>
                    <flux:text size="sm" class="shrink-0">{{ $message->created_at->diffForHumans(short: true) }}</flux:text>
                </a>
            @empty
                <flux:text class="mt-3">{{ __('No messages yet.') }}</flux:text>
            @endforelse
        </section>
    </div>
</div>
