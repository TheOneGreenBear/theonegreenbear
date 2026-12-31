<?php

namespace App\Services;

use App\Models\AnimeEntry;
use App\Models\DayLog;
use App\Models\GithubRepo;
use App\Models\GymGoal;
use App\Models\LogbookEntry;
use App\Models\Post;
use App\Models\SteamGame;
use App\Models\Workout;
use App\Models\WorkoutSet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * One timeline of recent activity across the site's sources: blog posts, Steam, MyAnimeList,
 * GitHub, the gym log, new personal bests and work on the car. Hidden (curated-out) items are left out.
 */
class ActivityFeed
{
    /**
     * The most recent events, newest first.
     *
     * @return Collection<int, array{type: string, verb: string, title: string, detail: ?string, url: ?string, external: bool, at: Carbon, dateOnly: bool}>
     */
    public function latest(int $limit = 8): Collection
    {
        return collect()
            ->merge($this->posts($limit))
            ->merge($this->games($limit))
            ->merge($this->anime($limit))
            ->merge($this->code($limit))
            ->merge($this->workouts($limit))
            ->merge($this->records($limit))
            ->merge($this->car($limit))
            // Same moment: keep a stable, sensible order (a record before the session it came from).
            ->sortBy([['at', 'desc'], ['order', 'asc']])
            ->take($limit)
            ->map(fn (array $event) => collect($event)->except('order')->all())
            ->values();
    }

    /**
     * Everything on file between two moments, oldest first. Besides the latest state of each item this
     * uses the daily log the syncs keep, so a game played on ten days is there ten times.
     *
     * @return Collection<int, array{type: string, verb: string, title: string, detail: ?string, url: ?string, external: bool, at: Carbon, dateOnly: bool, order: int}>
     */
    public function between(Carbon $from, Carbon $to): Collection
    {
        $dates = [$from, $to];

        return collect()
            ->merge($this->finishedShows($dates))
            ->merge($this->logged($dates))
            ->merge($this->posts(null, $dates))
            ->merge($this->games(null, $dates))
            ->merge($this->anime(null, $dates)->where('verb', __('Watching')))
            ->merge($this->code(null, $dates))
            ->merge($this->workouts(null, $dates))
            ->merge($this->records(null, $dates))
            ->merge($this->car(null, $dates))
            // The daily log and the latest state can both know about the same day; once is enough.
            ->unique(fn (array $event) => $event['type'].'|'.$event['title'].'|'.$event['at']->toDateString())
            ->sortBy([['at', 'asc'], ['order', 'asc']])
            ->values();
    }

    private function posts(?int $limit, ?array $dates = null): Collection
    {
        return $this->within($dates, 'published_at', Post::published())->latest('published_at')->take($limit)->get()->map(fn (Post $post) => $this->event(
            type: 'post', verb: __('Published'), title: $post->title,
            detail: __(':minutes min read', ['minutes' => $post->readingMinutes()]),
            url: route('blog.show', $post), at: $post->published_at,
        ));
    }

    private function games(?int $limit, ?array $dates = null): Collection
    {
        return $this->within($dates, 'last_played_at', SteamGame::visible())->whereNotNull('last_played_at')->latest('last_played_at')->take($limit)->get()
            ->map(fn (SteamGame $game) => $this->event(
                type: 'game', verb: __('Played'), title: $game->name,
                detail: $game->playtime_2weeks ? __(':hours h in the last 2 weeks', ['hours' => round($game->playtime_2weeks / 60, 1)]) : null,
                url: route('games'), at: $game->last_played_at,
            ));
    }

    private function anime(?int $limit, ?array $dates = null): Collection
    {
        return $this->within($dates, 'list_updated_at', AnimeEntry::visible())->whereIn('status', ['watching', 'completed'])->whereNotNull('list_updated_at')
            ->latest('list_updated_at')->take($limit)->get()
            ->map(fn (AnimeEntry $entry) => $this->event(
                type: 'anime',
                verb: $entry->status === 'completed' ? __('Finished') : __('Watching'),
                title: $entry->title,
                detail: $entry->status === 'watching' && $entry->episodes_watched
                    ? ($entry->num_episodes
                        ? __('Episode :watched of :total', ['watched' => $entry->episodes_watched, 'total' => $entry->num_episodes])
                        : __('Episode :watched', ['watched' => $entry->episodes_watched]))
                    : null,
                url: route('anime'), at: $entry->list_updated_at,
            ));
    }

    private function code(?int $limit, ?array $dates = null): Collection
    {
        return $this->within($dates, 'pushed_at', GithubRepo::visible())->whereNotNull('pushed_at')->latest('pushed_at')->take($limit)->get()
            ->map(fn (GithubRepo $repo) => $this->event(
                type: 'code', verb: __('Pushed to'), title: $repo->displayName(),
                detail: $repo->language, url: $repo->html_url, external: true, at: $repo->pushed_at,
            ));
    }

    private function workouts(?int $limit, ?array $dates = null): Collection
    {
        return $this->within($dates, 'performed_on', Workout::query())->latest('performed_on')->latest('id')->take($limit)->get()->map(fn (Workout $workout) => $this->event(
            type: 'gym', verb: __('Trained'), title: $workout->title,
            detail: collect([$workout->focusLabel(), $workout->duration_minutes ? __(':minutes min', ['minutes' => $workout->duration_minutes]) : null])->filter()->implode(' · '),
            url: route('gym'), at: $workout->performed_on, dateOnly: true, order: 1,
        ));
    }

    private function records(?int $limit, ?array $dates = null): Collection
    {
        $progress = WorkoutSet::progress();
        $goals = GymGoal::board($progress)->groupBy('key');

        return $progress
            ->flatMap(fn (array $lift, string $key) => $lift['points']->where('record', true)->map(fn (array $point) => $this->event(
                type: 'record',
                verb: $goals->get($key)?->contains(fn (array $standing) => $standing['reached_on']?->eq($point['date'])) ? __('Goal reached') : __('New PB'),
                title: __(':exercise :kg kg', ['exercise' => $lift['exercise'], 'kg' => rtrim(rtrim(number_format($point['kg'], 2), '0'), '.')]),
                detail: trans_choice(':count rep|:count reps', $point['reps']),
                url: route('gym'), at: $point['date'], dateOnly: true, order: 0,
            )))
            ->when($dates, fn (Collection $records) => $records->filter(fn (array $record) => $record['at']->between(...$dates)))
            ->sortByDesc('at')
            ->take($limit);
    }

    private function car(?int $limit, ?array $dates = null): Collection
    {
        return $this->within($dates, 'done_on', LogbookEntry::query())->newestFirst()->take($limit)->get()->map(fn (LogbookEntry $entry) => $this->event(
            type: 'car', verb: __('Worked on the car'), title: $entry->title,
            detail: $entry->kindLabel(),
            url: route('garage')."#log-{$entry->id}", at: $entry->done_on, dateOnly: true,
        ));
    }

    /** Shows by the day they were finished (the feed itself goes by when the list last changed). */
    private function finishedShows(array $dates): Collection
    {
        return AnimeEntry::visible()->where('status', 'completed')->whereBetween('finished_on', $dates)->get()
            ->map(fn (AnimeEntry $entry) => $this->event(
                type: 'anime', verb: __('Finished'), title: $entry->title,
                detail: $entry->score ? "★ {$entry->score}" : null,
                url: route('anime'), at: $entry->finished_on, dateOnly: true,
            ));
    }

    /** What the syncs saw happen, day by day (see DayLog). */
    private function logged(array $dates): Collection
    {
        $days = array_map(fn (Carbon $date) => $date->toDateString(), $dates);

        return DayLog::visible()->with('subject')->whereBetween('day', $days)->get()->map(function (DayLog $log) {
            $at = Carbon::parse($log->day);

            return match ($log->subject_type) {
                'game' => $this->event(
                    type: 'game', verb: __('Played'), title: $log->subject->name,
                    detail: __(':hours h', ['hours' => SteamGame::hours($log->amount)]),
                    url: route('games'), at: $at, dateOnly: true,
                ),
                'anime' => $this->event(
                    type: 'anime', verb: __('Watched'), title: $log->subject->title,
                    detail: trans_choice(':count episode|:count episodes', $log->amount),
                    url: route('anime'), at: $at, dateOnly: true,
                ),
                'project' => $this->event(
                    type: 'code', verb: __('Pushed to'), title: $log->subject->displayName(),
                    detail: $log->subject->language,
                    url: $log->subject->html_url, external: true, at: $at, dateOnly: true,
                ),
            };
        });
    }

    /** Only the rows between two dates, when dates are given. */
    private function within(?array $dates, string $column, Builder $query): Builder
    {
        return $query->when($dates, fn (Builder $rows) => $rows->whereBetween($column, $dates));
    }

    private function event(string $type, string $verb, string $title, ?string $detail, ?string $url, Carbon $at, bool $external = false, bool $dateOnly = false, int $order = 2): array
    {
        return compact('type', 'verb', 'title', 'detail', 'url', 'external', 'at', 'dateOnly', 'order');
    }
}
