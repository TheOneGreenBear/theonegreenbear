<?php

namespace App\Http\Controllers;

use App\Models\GymGoal;
use App\Models\Workout;
use App\Models\WorkoutSet;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class GymController extends Controller
{
    /** How many lifts get a progress chart. */
    private const CHARTED_LIFTS = 6;

    /** How many reached goals stay on show. */
    private const REACHED_GOALS = 4;

    public function __invoke(): View
    {
        $workouts = Workout::with('sets')->latest('performed_on')->latest('id')->paginate(10);
        abort_if($workouts->currentPage() > $workouts->lastPage(), 404);

        // Sessions per week for the last twelve weeks, oldest first, for the consistency strip.
        $since = now()->startOfWeek()->subWeeks(11);
        $dates = Workout::where('performed_on', '>=', $since)->pluck('performed_on');
        $weeks = collect(range(0, 11))->map(function (int $i) use ($since, $dates) {
            $start = $since->copy()->addWeeks($i);

            return [
                'start' => $start,
                'count' => $dates->filter(fn (Carbon $d) => $d->between($start, $start->copy()->endOfWeek()))->count(),
            ];
        });

        $progress = WorkoutSet::progress();
        [$reached, $open] = GymGoal::board($progress)->partition(fn (array $standing) => $standing['reached_on'] !== null);

        return view('gym', [
            'workouts' => $workouts,
            'personalBests' => WorkoutSet::personalBests()->take(8),
            // Progress charts: the most-trained lifts with at least two sessions to compare.
            'progress' => $progress
                ->filter(fn (array $lift) => $lift['points']->count() >= 2)
                ->sortByDesc(fn (array $lift) => $lift['points']->count())
                ->take(self::CHARTED_LIFTS)
                ->values(),
            'goals' => $open->concat($reached->take(self::REACHED_GOALS)),
            'weeks' => $weeks,
            'maxPerWeek' => max(1, $weeks->max('count')),
            'total' => Workout::count(),
            'thisMonth' => Workout::where('performed_on', '>=', now()->startOfMonth())->count(),
            'totalMinutes' => (int) Workout::sum('duration_minutes'),
            'streak' => $this->weekStreak($dates),
        ]);
    }

    /** Weeks in a row, up to this one, with at least one session (this week may still be empty). */
    private function weekStreak($dates): int
    {
        $streak = 0;
        $week = now()->startOfWeek();

        if (! $dates->contains(fn (Carbon $d) => $d->gte($week))) {
            $week->subWeek();
        }

        while ($dates->contains(fn (Carbon $d) => $d->between($week, $week->copy()->endOfWeek()))) {
            $streak++;
            $week->subWeek();
        }

        return $streak;
    }
}
