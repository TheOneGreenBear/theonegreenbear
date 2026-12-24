<?php

namespace App\Services;

use App\Actions\Sync\SyncSpotify;
use App\Models\AnimeEntry;
use App\Models\Comment;
use App\Models\DayLog;
use App\Models\GithubRepo;
use App\Models\GuestbookEntry;
use App\Models\Post;
use App\Models\ProviderSnapshot;
use App\Models\SteamGame;
use App\Models\Workout;
use App\Models\WorkoutSet;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Looks back on one year of everything the site keeps track of, for the debrief page. */
class Debrief
{
    /** A grizzly bear, more or less. For putting lifted weight into perspective. */
    private const KG_PER_BEAR = 270;

    /** How many items the "best of" lists show. */
    private const TOP = 5;

    private Carbon $from;

    private Carbon $to;

    public function __construct(private readonly ActivityFeed $feed) {}

    /**
     * The years that can be looked back on, newest first: from the first post or workout until now.
     *
     * @return Collection<int, int>
     */
    public static function years(): Collection
    {
        $first = collect([Post::published()->min('published_at'), Workout::min('performed_on')])->filter()->min();

        return collect(range(now()->year, $first ? Carbon::parse($first)->year : now()->year));
    }

    /** The year to show first. All through January that is still the year that just ended. */
    public static function currentYear(): int
    {
        return max(self::years()->min(), now()->subMonthNoOverflow()->year);
    }

    /** @return array<string, mixed> Everything the page shows; a source with nothing on file is null. */
    public function of(int $year): array
    {
        $this->from = Carbon::create($year)->startOfYear();
        $this->to = Carbon::create($year)->endOfYear();

        $days = $this->feed->between($this->from, $this->to)->groupBy(fn (array $event) => $event['at']->toDateString());

        return [
            'year' => $year,
            'isOver' => $year < now()->year,
            'days' => $days,
            'busiest' => $days->isEmpty() ? null : Carbon::parse($days->sortByDesc(fn (Collection $events) => $events->count())->keys()->first()),
            'streak' => $this->longestStreak($days->keys()),
            'gym' => $this->gym(),
            'anime' => $this->anime(),
            'games' => $this->games(),
            'music' => $this->music($year),
            'code' => $this->code(),
            'blog' => $this->blog(),
            'visitors' => $this->visitors(),
            // When the daily log started, if that was too late to cover the whole year.
            'logStart' => $this->logCoversYear() ? null : Carbon::parse(DayLog::min('day') ?? now()),
        ];
    }

    private function logCoversYear(): bool
    {
        $start = DayLog::min('day');

        return $start !== null && $start <= $this->from->toDateString();
    }

    /**
     * The most days in a row with something on file.
     *
     * @param  Collection<int, string>  $dates
     */
    private function longestStreak(Collection $dates): int
    {
        $longest = $current = 0;
        $expected = null;

        foreach ($dates->sort() as $date) {
            $current = $date === $expected ? $current + 1 : 1;
            $longest = max($longest, $current);
            $expected = Carbon::parse($date)->addDay()->toDateString();
        }

        return $longest;
    }

    private function gym(): ?array
    {
        $workouts = Workout::with('sets')->whereBetween('performed_on', [$this->from, $this->to])->get();

        if ($workouts->isEmpty()) {
            return null;
        }

        $kg = $workouts->sum(fn (Workout $workout) => $workout->volumeKg());

        return [
            'sessions' => $workouts->count(),
            'hours' => intdiv($workouts->sum('duration_minutes'), 60),
            'tonnes' => (int) round($kg / 1000),
            'bears' => (int) round($kg / self::KG_PER_BEAR),
            'weekday' => $workouts->countBy(fn (Workout $workout) => $workout->performed_on->format('l'))->sortDesc()->keys()->first(),
            'gains' => $this->gains(),
        ];
    }

    /**
     * The lifts that went up most: the best before this year (or this year's first session, when
     * there was none) against the best of the year.
     *
     * @return Collection<int, array{exercise: string, from: float, to: float}>
     */
    private function gains(): Collection
    {
        return WorkoutSet::progress()
            ->map(function (array $lift) {
                [$earlier, $since] = $lift['points']->partition(fn (array $point) => $point['date']->lt($this->from));
                $year = $since->filter(fn (array $point) => $point['date']->lte($this->to));

                return [
                    'exercise' => $lift['exercise'],
                    'from' => $earlier->max('kg') ?? $year->first()['kg'] ?? 0,
                    'to' => $year->max('kg') ?? 0,
                ];
            })
            ->filter(fn (array $lift) => $lift['to'] > $lift['from'])
            ->sortByDesc(fn (array $lift) => $lift['to'] - $lift['from'])
            ->take(self::TOP)
            ->values();
    }

    private function anime(): ?array
    {
        $finished = AnimeEntry::visible()->where('status', 'completed')->whereBetween('finished_on', [$this->from, $this->to])->get();

        return $finished->isEmpty() ? null : [
            'finished' => $finished->count(),
            'episodes' => $finished->sum('num_episodes'),
            'best' => $finished->sortBy([['score', 'desc'], ['title', 'asc']])->take(self::TOP),
        ];
    }

    private function games(): ?array
    {
        $minutes = $this->logged('game');
        $played = SteamGame::visible()
            ->where(fn ($games) => $games->whereBetween('last_played_at', [$this->from, $this->to])->orWhereIn('id', $minutes->keys()))
            ->get();

        if ($played->isEmpty()) {
            return null;
        }

        // Hours for one year alone are only known once the daily log covers all of it. Until then the
        // best that can be shown is the total Steam gives, which counts every year.
        $isWholeYear = $this->logCoversYear();
        $minutesOf = fn (SteamGame $game) => $isWholeYear ? $minutes->get($game->id, 0) : $game->playtime_forever;

        return [
            'played' => $played->count(),
            'hours' => $isWholeYear ? (int) round($minutes->sum() / 60) : null,
            'isWholeYear' => $isWholeYear,
            'most' => $played->sortByDesc($minutesOf)->take(self::TOP)
                ->map(fn (SteamGame $game) => ['name' => $game->name, 'hours' => (int) round($minutesOf($game) / 60)])
                ->values(),
        ];
    }

    private function music(int $year): ?array
    {
        $music = ProviderSnapshot::for(SyncSpotify::yearKey($year))?->payload;

        return empty($music['top_artists']) ? null : $music;
    }

    private function code(): ?array
    {
        $dates = [$this->from, $this->to];
        $projects = GithubRepo::visible()
            ->where(fn ($repos) => $repos->whereBetween('pushed_at', $dates)->orWhereBetween('repo_created_at', $dates)->orWhereIn('id', $this->logged('project')->keys()))
            ->latest('pushed_at')
            ->get();

        return $projects->isEmpty() ? null : [
            'projects' => $projects,
            'started' => $projects->filter(fn (GithubRepo $repo) => $repo->repo_created_at?->between(...$dates))->count(),
            'languages' => $projects->whereNotNull('language')->countBy('language')->sortDesc()->keys(),
        ];
    }

    private function blog(): ?array
    {
        $posts = Post::published()->whereBetween('published_at', [$this->from, $this->to])->latest('published_at')->get();

        return $posts->isEmpty() ? null : [
            'posts' => $posts->count(),
            'words' => $posts->sum(fn (Post $post) => $post->wordCount()),
            'mostRead' => $posts->sortByDesc('views')->take(self::TOP)->values(),
        ];
    }

    private function visitors(): ?array
    {
        $dates = [$this->from, $this->to];
        $comments = Comment::approved()->whereBetween('created_at', $dates)->count();
        $notes = GuestbookEntry::approved()->whereBetween('created_at', $dates)->count();

        return $comments + $notes === 0 ? null : compact('comments', 'notes');
    }

    /** What the daily log adds up to over the year for each game or project: id => amount. */
    private function logged(string $type): Collection
    {
        return DayLog::visible()
            ->where('subject_type', $type)
            ->whereBetween('day', [$this->from->toDateString(), $this->to->toDateString()])
            ->get()
            ->groupBy('subject_id')
            ->map(fn (Collection $logs) => $logs->sum('amount'));
    }
}
