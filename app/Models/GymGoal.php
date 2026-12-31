<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** A weight to lift one day. How far along it is comes from the gym log, so nothing has to be ticked off. */
class GymGoal extends Model
{
    /** How far back the pace is measured. */
    public const PACE_WEEKS = 26;

    /** With less than this many days of training there is no telling how fast it goes. */
    private const LEAST_DAYS = 28;

    /** Further away than this many years, a month is made up more than worked out. */
    private const MOST_YEARS = 2;

    protected $fillable = ['exercise', 'target_kg'];

    protected function casts(): array
    {
        return ['target_kg' => 'float'];
    }

    /**
     * Every goal with how it stands: first the ones to go, closest first, then the reached ones, latest first.
     *
     * @param  Collection<string, array{exercise: string, points: Collection}>|null  $progress  from WorkoutSet::progress(), if at hand
     * @return Collection<int, array{goal: self, key: string, best: ?float, share: int, reached_on: ?Carbon, outlook: string}>
     */
    public static function board(?Collection $progress = null): Collection
    {
        $goals = self::all();
        $progress ??= $goals->isEmpty() ? collect() : WorkoutSet::progress();

        [$reached, $open] = $goals
            ->map(fn (self $goal) => $goal->standing($progress->get($goal->key())['points'] ?? collect()))
            ->partition(fn (array $standing) => $standing['reached_on'] !== null);

        return $open->sortByDesc(fn (array $standing) => $standing['best'] / $standing['goal']->target_kg)
            ->concat($reached->sortByDesc('reached_on'))->values();
    }

    /** How WorkoutSet::progress() names the exercise. */
    public function key(): string
    {
        return mb_strtolower(trim($this->exercise));
    }

    /** @param  Collection<int, array{date: Carbon, kg: float}>  $points  the heaviest set of every session, oldest first */
    private function standing(Collection $points): array
    {
        $best = $points->max('kg');
        $reachedOn = $points->firstWhere('kg', '>=', $this->target_kg)['date'] ?? null;

        return [
            'goal' => $this,
            'key' => $this->key(),
            'best' => $best,
            // Rounded down, so it only says 100 when it is there.
            'share' => $reachedOn ? 100 : (int) floor($best / $this->target_kg * 100),
            'reached_on' => $reachedOn,
            'outlook' => match (true) {
                $reachedOn !== null => __('Reached on :date', ['date' => $reachedOn->format('j M Y')]),
                $best === null => __('Nothing logged for this lift yet.'),
                default => $this->outlook($points, $best),
            },
        ];
    }

    /** Roughly when, if the best goes up as fast as it did over the last half year. */
    private function outlook(Collection $points, float $best): string
    {
        $today = Carbon::parse(now(config('site.timezone'))->toDateString());
        $from = $points->first()['date']->max($today->copy()->subWeeks(self::PACE_WEEKS));
        $days = (int) $from->diffInDays($today);
        $gain = $best - $points->filter(fn (array $point) => $point['date']->lte($from))->max('kg');

        if ($days < self::LEAST_DAYS) {
            return __('Too early to say when.');
        }

        if ($gain <= 0) {
            return __('No new best since :date, so no date yet.', ['date' => $points->firstWhere('kg', $best)['date']->format('j M Y')]);
        }

        $left = (int) ceil(($this->target_kg - $best) / ($gain / $days));
        $pace = ['gain' => WorkoutSet::trimNumber($gain), 'date' => $from->format('j M Y')];

        return $left > self::MOST_YEARS * 365
            ? __('More than two years away, going by +:gain kg since :date.', $pace)
            : __('Around :month, going by +:gain kg since :date.', $pace + ['month' => $today->addDays($left)->format('F Y')]);
    }
}
