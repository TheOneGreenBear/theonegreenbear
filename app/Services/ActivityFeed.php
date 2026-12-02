<?php

namespace App\Services;

use App\Models\AnimeEntry;
use App\Models\GithubRepo;
use App\Models\Post;
use App\Models\SteamGame;
use App\Models\Workout;
use App\Models\WorkoutSet;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * One timeline of recent activity across the site's sources: blog posts, Steam, MyAnimeList,
 * GitHub, the gym log and new personal bests. Hidden (curated-out) items are left out.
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
            // Same moment: keep a stable, sensible order (a record before the session it came from).
            ->sortBy([['at', 'desc'], ['order', 'asc']])
            ->take($limit)
            ->map(fn (array $event) => collect($event)->except('order')->all())
            ->values();
    }

    private function posts(int $limit): Collection
    {
        return Post::published()->latest('published_at')->take($limit)->get()->map(fn (Post $post) => $this->event(
            type: 'post', verb: __('Published'), title: $post->title,
            detail: __(':minutes min read', ['minutes' => $post->readingMinutes()]),
            url: route('blog.show', $post), at: $post->published_at,
        ));
    }

    private function games(int $limit): Collection
    {
        return SteamGame::visible()->whereNotNull('last_played_at')->latest('last_played_at')->take($limit)->get()
            ->map(fn (SteamGame $game) => $this->event(
                type: 'game', verb: __('Played'), title: $game->name,
                detail: $game->playtime_2weeks ? __(':hours h in the last 2 weeks', ['hours' => round($game->playtime_2weeks / 60, 1)]) : null,
                url: route('games'), at: $game->last_played_at,
            ));
    }

    private function anime(int $limit): Collection
    {
        return AnimeEntry::visible()->whereIn('status', ['watching', 'completed'])->whereNotNull('list_updated_at')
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

    private function code(int $limit): Collection
    {
        return GithubRepo::visible()->whereNotNull('pushed_at')->latest('pushed_at')->take($limit)->get()
            ->map(fn (GithubRepo $repo) => $this->event(
                type: 'code', verb: __('Pushed to'), title: $repo->displayName(),
                detail: $repo->language, url: $repo->html_url, external: true, at: $repo->pushed_at,
            ));
    }

    private function workouts(int $limit): Collection
    {
        return Workout::latest('performed_on')->latest('id')->take($limit)->get()->map(fn (Workout $workout) => $this->event(
            type: 'gym', verb: __('Trained'), title: $workout->title,
            detail: collect([$workout->focusLabel(), $workout->duration_minutes ? __(':minutes min', ['minutes' => $workout->duration_minutes]) : null])->filter()->implode(' · '),
            url: route('gym'), at: $workout->performed_on, dateOnly: true, order: 1,
        ));
    }

    private function records(int $limit): Collection
    {
        return WorkoutSet::progress()
            ->flatMap(fn (array $lift) => $lift['points']->where('record', true)->map(fn (array $point) => $this->event(
                type: 'record', verb: __('New PB'),
                title: __(':exercise :kg kg', ['exercise' => $lift['exercise'], 'kg' => rtrim(rtrim(number_format($point['kg'], 2), '0'), '.')]),
                detail: trans_choice(':count rep|:count reps', $point['reps']),
                url: route('gym'), at: $point['date'], dateOnly: true, order: 0,
            )))
            ->sortByDesc('at')
            ->take($limit);
    }

    private function event(string $type, string $verb, string $title, ?string $detail, ?string $url, Carbon $at, bool $external = false, bool $dateOnly = false, int $order = 2): array
    {
        return compact('type', 'verb', 'title', 'detail', 'url', 'external', 'at', 'dateOnly', 'order');
    }
}
