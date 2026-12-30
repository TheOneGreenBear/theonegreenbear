@php
    $favouriteGroups = [
        'post' => __('Posts'),
        'project' => __('Projects'),
        'game' => __('Games'),
        'anime' => __('Anime'),
    ];
@endphp

<x-layouts.site :title="__('Your file')">
    <x-glass-panel class="w-full max-w-6xl p-6 md:p-10">
        <x-file-header
            number="ID"
            :title="__('Your file')"
            :subtitle="__('Welcome back, :name.', ['name' => $user->name])"
            :stats="[
                __('Saved') => $favourites->flatten()->count(),
                __('Comments') => $user->comments()->count(),
                __('Reactions') => $reactionCount,
                __('Recs') => $recommendations->count(),
            ]"
        />

        <x-clearance :clearance="$clearance" :can-shred="$user->discoveries()->exists()" class="mb-12" />

        <div class="grid gap-10 lg:grid-cols-[1fr_22rem]">
            <div class="min-w-0 space-y-12">
                <!-- Favourites -->
                <section aria-labelledby="favourites-heading">
                    <h2 id="favourites-heading" class="mb-4 font-mono text-sm uppercase tracking-wider text-ink">{{ __('Saved') }}</h2>

                    @if ($favourites->isEmpty())
                        <x-empty-state :title="__('Nothing saved yet.')" :body="__('Use the Save button on posts, projects, games and anime to keep them here.')" />
                    @else
                        <div class="grid gap-6 sm:grid-cols-2">
                            @foreach ($favouriteGroups as $type => $label)
                                @continue(! $favourites->has($type))
                                <div>
                                    <h3 class="mb-2 font-mono text-[10px] uppercase tracking-[0.3em] text-ink/50">{{ $label }}</h3>
                                    <ul class="divide-y divide-dashed divide-ink/15 border-y border-ink/15">
                                        @foreach ($favourites[$type] as $favourite)
                                            <li class="flex items-center justify-between gap-3 py-2 font-mono">
                                                <a href="{{ $favourite->favouritable->favouriteUrl() }}" @if ($type !== 'post') target="_blank" rel="noopener" @endif class="min-w-0 truncate text-sm text-ink hover:text-azuki">{{ $favourite->favouritable->favouriteLabel() }}</a>
                                                <livewire:favourite-button :item="$favourite->favouritable" compact :key="'fav-'.$favourite->id" />
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                <!-- Recommendations -->
                <section aria-labelledby="recs-heading">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h2 id="recs-heading" class="font-mono text-sm uppercase tracking-wider text-ink">{{ __('Your recommendations') }}</h2>
                        <a href="{{ route('recommend') }}" class="bg-azuki px-3 py-1.5 font-mono text-[10px] uppercase tracking-[0.2em] text-paper transition hover:bg-azuki-dark">{{ __('Recommend something') }}</a>
                    </div>

                    @if ($recommendations->isEmpty())
                        <p class="font-mono text-xs text-ink/50">{{ __('Nothing sent yet. Know a great anime, game or album?') }}</p>
                    @else
                        <ul class="grid gap-3 sm:grid-cols-2">
                            @foreach ($recommendations as $rec)
                                <li class="border border-ink/10 bg-sand p-4 font-mono"><x-recommendation-row :rec="$rec" /></li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>

            <aside class="space-y-10">
                <!-- Recent comments -->
                <section aria-labelledby="comments-heading">
                    <h2 id="comments-heading" class="mb-4 font-mono text-sm uppercase tracking-wider text-ink">{{ __('Your comments') }}</h2>
                    @if ($comments->isEmpty())
                        <p class="font-mono text-xs text-ink/50">{{ __('No comments yet.') }}</p>
                    @else
                        <ul class="space-y-3">
                            @foreach ($comments as $comment)
                                <li class="border-l-2 {{ $comment->isApproved() ? 'border-ink/20' : 'border-dashed border-azuki/60' }} pl-3 font-mono">
                                    <p class="line-clamp-2 text-xs text-ink/80">{{ $comment->body }}</p>
                                    <p class="mt-1 text-[10px] uppercase tracking-wider text-ink/50">
                                        @if ($comment->commentable?->isPubliclyVisible())
                                            <a href="{{ route('blog.show', $comment->commentable) }}" class="hover:text-azuki">{{ Str::limit($comment->commentable->title, 30) }}</a> &middot;
                                        @endif
                                        {{ $comment->created_at->diffForHumans() }}
                                        @unless ($comment->isApproved()) &middot; <span class="text-azuki">{{ __('Pending') }}</span> @endunless
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <!-- Guestbook -->
                <section aria-labelledby="guestbook-heading">
                    <h2 id="guestbook-heading" class="mb-4 font-mono text-sm uppercase tracking-wider text-ink">{{ __('Guestbook') }}</h2>
                    @if ($guestbookEntries->isEmpty())
                        <a href="{{ route('guestbook') }}" class="font-mono text-xs text-azuki underline underline-offset-4">{{ __('Sign the guestbook') }}</a>
                    @else
                        <ul class="space-y-3">
                            @foreach ($guestbookEntries as $entry)
                                <li class="font-mono">
                                    <p class="line-clamp-2 text-xs text-ink/80">&ldquo;{{ $entry->body }}&rdquo;</p>
                                    <p class="mt-1 text-[10px] uppercase tracking-wider text-ink/50">{{ $entry->created_at->format('j M Y') }} @unless ($entry->isApproved()) &middot; <span class="text-azuki">{{ __('Pending') }}</span> @endunless</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <!-- Account -->
                <section class="border border-ink/15 p-4 font-mono">
                    <h2 class="mb-3 text-[10px] uppercase tracking-[0.3em] text-ink/60">{{ __('Account') }}</h2>
                    <ul class="space-y-2 text-xs uppercase tracking-[0.15em]">
                        <li><a href="{{ route('profile.edit') }}" class="text-ink hover:text-azuki">{{ __('Profile') }} &rarr;</a></li>
                        <li><a href="{{ route('user-password.edit') }}" class="text-ink hover:text-azuki">{{ __('Password') }} &rarr;</a></li>
                        <li><a href="{{ route('two-factor.show') }}" class="text-ink hover:text-azuki">{{ __('Two-factor auth') }} &rarr;</a></li>
                    </ul>
                </section>
            </aside>
        </div>
    </x-glass-panel>
</x-layouts.site>
