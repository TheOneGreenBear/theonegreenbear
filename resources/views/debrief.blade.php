@php
    use App\Models\WorkoutSet;

    $title = __(':year debrief', ['year' => $year]);
    $kg = fn (float $weight) => WorkoutSet::trimNumber($weight);

    // For link previews, e.g. "2026 on file: 132 sessions, 6 shows finished and 14 games played."
    $headlines = array_filter([
        $gym ? trans_choice(':count training session|:count training sessions', $gym['sessions']) : null,
        $anime ? trans_choice(':count show finished|:count shows finished', $anime['finished']) : null,
        $games ? trans_choice(':count game played|:count games played', $games['played']) : null,
        $blog ? trans_choice(':count post published|:count posts published', $blog['posts']) : null,
    ]);
    $description = $headlines
        ? __(':year on file: :list.', ['year' => $year, 'list' => Arr::join($headlines, ', ', ' '.__('and').' ')])
        : __('A look back at the year.');
@endphp

<x-layouts.site :title="$title" :description="$description">
    <x-glass-panel class="w-full max-w-6xl p-6 md:p-10">
        <x-file-header
            number="12"
            :title="$title"
            :subtitle="$isOver ? __('One year of games, anime, music, code and training.') : __('The year so far in games, anime, music, code and training.')"
            :stats="$days->isNotEmpty() ? [
                __('Days on file') => $days->count(),
                __('Best streak') => trans_choice(':count day|:count days', $streak),
                __('Busiest day') => $busiest->format('j M'),
            ] : []"
        />

        @if ($years->count() > 1)
            <nav class="no-scrollbar -mt-4 mb-8 flex gap-1 overflow-x-auto" aria-label="{{ __('Year') }}">
                @foreach ($years as $other)
                    <a href="{{ route('debrief', $other) }}" @if ($other === $year) aria-current="page" @endif
                       class="shrink-0 rounded-md px-3 py-2 font-mono text-xs tracking-wider transition {{ $other === $year ? 'bg-ink text-paper' : 'text-ink/70 hover:bg-ink/5 hover:text-ink' }}">{{ $other }}</a>
                @endforeach
            </nav>
        @endif

        @if ($days->isEmpty())
            <x-empty-state :title="__('Nothing on file for :year yet.', ['year' => $year])" :body="__('It fills up by itself as things happen.')" />
        @else
            <x-year-calendar :$year :$days :selected="$busiest" />

            <div class="mt-12 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                @if ($gym)
                    <x-debrief-card number="05" :title="__('Gym')" :href="route('gym')"
                        :figure="number_format($gym['sessions'])" :unit="trans_choice('session|sessions', $gym['sessions'])"
                        :list-title="__('Biggest gains')"
                        :list="$gym['gains']->map(fn (array $lift) => [$lift['exercise'], $kg($lift['from']).' → '.$kg($lift['to']).' kg'])">
                        @if ($gym['hours'])
                            {{ trans_choice(':count hour|:count hours', $gym['hours'], ['count' => number_format($gym['hours'])]) }} {{ __('of training. Favourite day: :weekday.', ['weekday' => $gym['weekday']]) }}
                        @endif
                        @if ($gym['bears'])
                            {{ __(':tonnes tonnes lifted, or :bears bears.', ['tonnes' => number_format($gym['tonnes']), 'bears' => number_format($gym['bears'])]) }}
                        @endif
                    </x-debrief-card>
                @endif

                @if ($anime)
                    <x-debrief-card number="03" :title="__('Anime')" :href="route('anime')"
                        :figure="number_format($anime['finished'])" :unit="trans_choice('show finished|shows finished', $anime['finished'])"
                        :list-title="__('Best of the year')"
                        :list="$anime['best']->map(fn ($entry) => [$entry->title, $entry->score ? '★ '.$entry->score : null, route('anime', ['status' => 'completed']).'#anime-'.$entry->id])">
                        @if ($anime['episodes'])
                            {{ trans_choice(':count episode|:count episodes', $anime['episodes'], ['count' => number_format($anime['episodes'])]) }} {{ __('from first to last.') }}
                        @endif
                    </x-debrief-card>
                @endif

                @if ($games)
                    <x-debrief-card number="02" :title="__('Games')" :href="route('games')"
                        :figure="number_format($games['played'])" :unit="trans_choice('game played|games played', $games['played'])"
                        :list-title="$games['isWholeYear'] ? __('Most played this year') : __('Most played, all years together')"
                        :list="$games['most']->map(fn (array $game) => [$game['name'], number_format($game['hours']).' h'])">
                        @if ($games['hours'])
                            {{ trans_choice(':count hour|:count hours', $games['hours'], ['count' => number_format($games['hours'])]) }} {{ __('of playing.') }}
                        @endif
                    </x-debrief-card>
                @endif

                @if ($music)
                    <x-debrief-card number="04" :title="__('Music')" :href="route('spotify')"
                        :figure="$music['top_artists'][0]['name']" :unit="__('artist of the year')"
                        :list-title="__('Most played songs')"
                        :list="collect($music['top_tracks'] ?? [])->map(fn (array $track) => [$track['name'], $track['artists']])">
                        @if (count($music['top_artists']) > 1)
                            {{ __('Followed by :artists.', ['artists' => Arr::join(array_column(array_slice($music['top_artists'], 1), 'name'), ', ', ' '.__('and').' ')]) }}
                        @endif
                    </x-debrief-card>
                @endif

                @if ($code)
                    <x-debrief-card number="01" :title="__('Projects')" :href="route('projects')"
                        :figure="number_format($code['projects']->count())" :unit="trans_choice('project worked on|projects worked on', $code['projects']->count())"
                        :list-title="__('On the bench')"
                        :list="$code['projects']->take(5)->map(fn ($repo) => [$repo->displayName(), $repo->language, route('projects').'#project-'.$repo->id])">
                        @if ($code['started'])
                            {{ trans_choice(':count of them new.', $code['started']) }}
                        @endif
                        @if ($code['languages']->isNotEmpty())
                            {{ __('Written in :languages.', ['languages' => $code['languages']->take(4)->join(', ', ' '.__('and').' ')]) }}
                        @endif
                    </x-debrief-card>
                @endif

                @if ($blog)
                    <x-debrief-card number="07" :title="__('Blog')" :href="route('blog.index')"
                        :figure="number_format($blog['posts'])" :unit="trans_choice('post published|posts published', $blog['posts'])"
                        :list-title="__('Most read')"
                        :list="$blog['mostRead']->map(fn ($post) => [$post->title, $post->views ? trans_choice(':count read|:count reads', $post->views, ['count' => number_format($post->views)]) : null, route('blog.show', $post)])">
                        {{ trans_choice(':count word|:count words', $blog['words'], ['count' => number_format($blog['words'])]) }} {{ __('in all.') }}
                    </x-debrief-card>
                @endif
            </div>

            @if ($visitors)
                <p class="mt-4 border border-ink/10 bg-sand p-5 font-mono text-xs leading-relaxed text-ink/70 md:p-6">
                    <span class="mr-2 bg-ink px-1.5 py-0.5 text-[10px] text-paper">09</span>
                    {{ __('And from you:') }}
                    {{ Arr::join(array_filter([
                        $visitors['comments'] ? trans_choice(':count comment|:count comments', $visitors['comments']) : null,
                        $visitors['notes'] ? trans_choice(':count note in the guestbook|:count notes in the guestbook', $visitors['notes']) : null,
                    ]), ' '.__('and').' ') }}.
                    {{ __('Thank you.') }}
                </p>
            @endif

            @if ($logStart)
                <p class="mt-8 max-w-3xl font-mono text-[11px] leading-relaxed text-ink/60">
                    {{ __('Small print: training and posts go by their own dates, but Steam, MyAnimeList and GitHub only say when something was last touched. Days before this site began its own daily log on :date are therefore missing some games, episodes and code.', ['date' => $logStart->format('j F Y')]) }}
                </p>
            @endif
        @endif
    </x-glass-panel>
</x-layouts.site>
