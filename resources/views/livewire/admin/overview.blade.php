<?php

use App\Models\Post;
use App\Models\Setting;
use App\Services\ControlRoom;
use App\Support\Release;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app')] #[Title('Admin')] class extends Component {
    use \App\Livewire\Concerns\OwnerOnly;

    public function with(): array
    {
        $room = new ControlRoom(auth()->user());

        return [
            'room' => $room,
            'waiting' => $room->waiting(),
            'ahead' => $room->ahead(),
            'machine' => $room->machine(),
            'drafts' => Post::whereNull('published_at')->latest('updated_at')->limit(4)->get(),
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

@php
    $things = $waiting->sum('count') + count($checks);
    $small = 'font-mono text-[10px] uppercase tracking-[0.2em]';
    $title = 'font-mono text-xs uppercase tracking-[0.18em] text-ink';
    $row = 'group flex items-center gap-4 py-3 transition hover:text-azuki focus-visible:outline-2 focus-visible:outline-azuki';
@endphp

<div class="flex w-full flex-col gap-6 text-ink">
    {{-- Greeting, with the bear that the night switch feeds. --}}
    <header class="flex items-end justify-between gap-6 border-b border-ink/15 pb-6">
        <div class="min-w-0">
            <p class="{{ $small }} text-ink/70">{{ now(config('site.timezone'))->format('l j F Y') }}</p>
            <h1 class="mt-4 break-words font-display text-4xl uppercase leading-[0.95] md:text-5xl">{{ $room->greeting() }}, {{ Str::before(auth()->user()->name, ' ') }}<span class="text-azuki">.</span></h1>
            <p class="mt-4 max-w-xl font-mono text-sm text-ink/70">{{ $things === 0
                ? __('Nothing needs you. The bear is taking the credit.')
                : trans_choice('{1} One thing needs you.|[2,*] :count things need you.', $things) }}</p>
            <div class="mt-6 flex flex-wrap gap-2">
                <flux:button :href="route('admin.posts.create')" variant="primary" icon="plus" wire:navigate>{{ __('New post') }}</flux:button>
                <flux:button :href="route('admin.gym')" icon="bolt" wire:navigate>{{ __('Log workout') }}</flux:button>
                <flux:button :href="route('admin.garage')" icon="wrench-screwdriver" wire:navigate>{{ __('Log car work') }}</flux:button>
            </div>
        </div>
        <x-bear class="h-24 w-auto shrink-0 max-sm:hidden md:h-40" />
    </header>

    @if ($maintenance)
        <flux:callout variant="warning" icon="exclamation-triangle" :heading="__('Maintenance mode is on. Visitors see the holding page.')">
            <x-slot name="actions">
                <flux:button size="sm" :href="route('admin.settings')" wire:navigate>{{ __('Site settings') }}</flux:button>
            </x-slot>
        </flux:callout>
    @endif

    <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-3">
        <section class="panel p-5 lg:col-span-2" aria-labelledby="needs-you">
            <h2 id="needs-you" class="{{ $title }}">{{ __('Needs you') }}</h2>

            @if ($things === 0)
                <p class="mt-4 font-mono text-sm text-ink/70">{{ __('All clear.') }}</p>
            @else
                <ul class="mt-3 divide-y divide-dashed divide-ink/20">
                    @foreach ($waiting as $item)
                        <li>
                            <a href="{{ $item['href'] }}" wire:navigate class="{{ $row }}">
                                <span class="w-12 shrink-0 font-display text-4xl leading-none tabular-nums">{{ $item['count'] }}</span>
                                <span class="min-w-0 flex-1 text-sm">{{ $item['label'] }}
                                    @if ($item['since']) <span class="block font-mono text-[11px] text-ink/70">{{ __('waiting for :time', ['time' => $item['since']->diffForHumans(syntax: true)]) }}</span> @endif
                                </span>
                                <flux:icon.arrow-right variant="micro" class="shrink-0 transition group-hover:translate-x-1" />
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($checks)
                    <div class="mt-4 border-l-4 border-azuki bg-paper p-4">
                        <h3 class="{{ $small }} text-azuki">{{ __('Security & privacy') }}</h3>
                        <ul class="mt-2 space-y-2 text-sm">
                            @foreach ($checks as $check)
                                <li>
                                    @if ($check['href'])
                                        <a href="{{ $check['href'] }}" wire:navigate class="underline decoration-ink/30 underline-offset-4 hover:text-azuki">{{ $check['label'] }}</a>
                                    @else
                                        {{ $check['label'] }}
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endif
        </section>

        <div class="grid grid-cols-1 gap-4 sm:max-lg:grid-cols-2">
            <section class="panel p-5" aria-labelledby="ahead">
                <h2 id="ahead" class="{{ $title }}">{{ __('Coming up') }}</h2>
                <ul class="mt-3 divide-y divide-dashed divide-ink/20">
                    @forelse ($ahead as $item)
                        <li>
                            <a href="{{ $item['href'] }}" wire:navigate class="flex items-baseline justify-between gap-3 py-2.5 transition hover:text-azuki focus-visible:outline-2 focus-visible:outline-azuki">
                                <span class="min-w-0"><span class="block truncate text-sm">{{ $item['title'] }}</span><span class="block font-mono text-[11px] text-ink/70">{{ $item['kind'] }} &middot; {{ $item['at']->format('j M Y') }}</span></span>
                                <span class="shrink-0 font-mono text-[11px] {{ $item['late'] ? 'bg-azuki px-1.5 py-0.5 text-paper' : 'text-ink/70' }}">{{ $item['when'] }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="py-2.5 font-mono text-sm leading-relaxed text-ink/70">{{ __('Nothing planned.') }} <a href="{{ route('admin.garage') }}" wire:navigate class="text-azuki underline underline-offset-4">{{ __('Add the dates for the car') }}</a></li>
                    @endforelse
                </ul>
            </section>

            <section class="panel p-5" aria-labelledby="drafts">
                <h2 id="drafts" class="{{ $title }}">{{ __('Drafts') }}</h2>
                <ul class="mt-3 divide-y divide-dashed divide-ink/20">
                    @forelse ($drafts as $post)
                        <li><a href="{{ route('admin.posts.edit', $post) }}" wire:navigate class="flex items-baseline justify-between gap-3 py-2.5 text-sm transition hover:text-azuki focus-visible:outline-2 focus-visible:outline-azuki"><span class="min-w-0 truncate">{{ $post->title }}</span><span class="shrink-0 font-mono text-[11px] text-ink/70">{{ $post->updated_at->diffForHumans(short: true) }}</span></a></li>
                    @empty
                        <li class="py-2.5 font-mono text-sm text-ink/70">{{ __('No drafts.') }}</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>

    <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($room->numbers() as $number)
            <div class="panel flex flex-col p-5 transition focus-within:border-ink/60 hover:border-ink/60">
                <dt class="{{ $small }} text-ink/70"><a href="{{ $number['href'] }}" wire:navigate class="outline-none after:absolute after:inset-0">{{ $number['label'] }}</a></dt>
                <dd class="mt-3 font-display text-5xl leading-none">{{ number_format($number['value']) }}</dd>
                <dd class="mt-2 line-clamp-2 font-mono text-[11px] leading-relaxed text-ink/70">{{ $number['context'] }}</dd>
                @if ($number['weeks'])
                    <dd class="relative z-10 mt-auto pt-5">
                        <x-week-bars :weeks="$number['weeks']" />
                        <p class="mt-1.5 flex justify-between font-mono text-[10px] text-ink/70" aria-hidden="true"><span>{{ __(':count weeks', ['count' => ControlRoom::WEEKS]) }}</span><span>{{ __('this week') }}</span></p>
                    </dd>
                @endif
            </div>
        @endforeach
    </dl>

    <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-3">
        <section class="panel p-5 lg:col-span-2" aria-labelledby="visitors">
            <h2 id="visitors" class="{{ $title }}">{{ __('Latest from visitors') }}</h2>
            <ol class="mt-3 divide-y divide-dashed divide-ink/20">
                @forelse ($room->visitors() as $item)
                    <li>
                        <a href="{{ $item['href'] }}" wire:navigate class="grid grid-cols-[5.5rem_minmax(0,1fr)] items-baseline gap-x-3 py-3 transition hover:text-azuki focus-visible:outline-2 focus-visible:outline-azuki sm:grid-cols-[5.5rem_minmax(0,1fr)_auto]">
                            <span><span class="px-1.5 py-0.5 font-mono text-[10px] uppercase tracking-wider {{ $item['waiting'] ? 'bg-azuki text-paper' : 'bg-ink text-paper' }}">{{ $item['kind'] }}</span></span>
                            <span class="min-w-0 text-sm"><span class="font-medium">{{ $item['who'] }}</span> <span class="break-words text-ink/70">{{ $item['text'] ?? __('made an account') }}</span></span>
                            <span class="font-mono text-[11px] text-ink/70 max-sm:col-start-2">{{ $item['at']->diffForHumans() }}@if ($item['waiting']) <span class="text-azuki">&middot; {{ __('waiting') }}</span>@endif</span>
                        </a>
                    </li>
                @empty
                    <li class="py-3 font-mono text-sm text-ink/70">{{ __('Nobody yet. The bear can wait.') }}</li>
                @endforelse
            </ol>
        </section>

        <section class="panel p-5" aria-labelledby="cave">
            <h2 id="cave" class="{{ $title }}">{{ __('The cave') }}</h2>

            @if ($machine)
                <p class="mt-3 text-sm">{{ $machine->mood() }}</p>
                @unless ($machine->isStale())
                    <dl class="mt-4 space-y-3 font-mono">
                        @if ($machine->temperature !== null)
                            {{-- A Raspberry Pi slows itself down from 80 degrees and is at its limit at 85. --}}
                            <x-meter :label="__('Temperature')" :value="(int) min(100, round($machine->temperature / 85 * 100))" :figure="$machine->temperature.' °C'" :full="$machine->temperature >= 75" :warning="__('hot')" />
                        @endif
                        @foreach ($machine->meters() as $label => $value)
                            <x-meter :$label :$value :full="$value >= 85" />
                        @endforeach
                    </dl>
                @endunless
            @endif

            <dl class="mt-5 divide-y divide-dashed divide-ink/20 border-t border-dashed border-ink/20 font-mono text-xs">
                @foreach ($room->syncs() as $label => $sync)
                    <div class="flex items-baseline justify-between gap-3 py-2">
                        <dt class="flex items-center gap-2"><span class="size-2 shrink-0 {{ match ($sync['ok']) { true => 'bg-ink', false => 'bg-azuki', null => 'border border-ink/40' } }}" aria-hidden="true"></span>{{ $label }}</dt>
                        <dd class="{{ $sync['ok'] === false ? 'text-azuki' : 'text-ink/70' }}">{{ match ($sync['ok']) { true => $sync['at']->diffForHumans(), false => __('failed :time', ['time' => $sync['at']->diffForHumans()]), null => __('not set up') } }}</dd>
                    </div>
                @endforeach
                @if ($updated = Release::updatedAt())
                    <div class="flex items-baseline justify-between gap-3 py-2"><dt>{{ __('Version') }} {{ Release::commit() }}</dt><dd class="text-ink/70">{{ __('live since :time', ['time' => $updated->diffForHumans()]) }}</dd></div>
                @endif
            </dl>
        </section>
    </div>
</div>
