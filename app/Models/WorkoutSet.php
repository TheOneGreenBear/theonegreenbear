<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * One exercise in a workout: a strength entry (Bench press 3 x 8 @ 60 kg) or a cardio entry
 * (Rowing machine 20 min, 5 km), which has time and distance instead of sets, reps and weight.
 */
class WorkoutSet extends Model
{
    public const KINDS = ['strength' => 'Weights', 'cardio' => 'Cardio'];

    protected $fillable = ['exercise', 'kind', 'sets', 'reps', 'weight_kg', 'duration_minutes', 'distance_km', 'position'];

    protected $attributes = ['kind' => 'strength'];

    protected function casts(): array
    {
        return [
            'sets' => 'integer',
            'reps' => 'integer',
            'weight_kg' => 'float',
            'duration_minutes' => 'integer',
            'distance_km' => 'float',
            'position' => 'integer',
        ];
    }

    public function workout(): BelongsTo
    {
        return $this->belongsTo(Workout::class);
    }

    public function isCardio(): bool
    {
        return $this->kind === 'cardio';
    }

    /** A number without trailing zeros: 62.50 -> "62.5", 60.00 -> "60". */
    public static function trimNumber(float $number): string
    {
        return rtrim(rtrim(number_format($number, 2), '0'), '.');
    }

    /** One-line description, e.g. "Bench press 3×8 @ 60kg" or "Rowing machine 20 min · 5 km". */
    public function summary(): string
    {
        if ($this->isCardio()) {
            return trim($this->exercise.' '.$this->cardioDetail());
        }

        return $this->exercise.' '.$this->sets.'×'.$this->reps.($this->weight_kg > 0 ? ' @ '.self::trimNumber($this->weight_kg).'kg' : '');
    }

    /** "20 min · 5 km", either part left out when not recorded. */
    public function cardioDetail(): string
    {
        return collect([
            $this->duration_minutes ? $this->duration_minutes.' min' : null,
            $this->distance_km ? self::trimNumber($this->distance_km).' km' : null,
        ])->filter()->implode(' · ');
    }

    /** Estimated one-rep max (Epley), used to compare sets with different rep counts. */
    public function estimatedOneRepMax(): float
    {
        return $this->reps <= 1 ? $this->weight_kg : round($this->weight_kg * (1 + $this->reps / 30), 1);
    }

    /**
     * Each weighted exercise's history: the heaviest set of every session, oldest first, with
     * `record` marking sessions that beat every earlier session (the first session doesn't count,
     * as there's nothing to beat). Exercises are matched ignoring case and surrounding spaces.
     *
     * @return Collection<string, array{exercise: string, points: Collection<int, array{date: Carbon, kg: float, reps: int, record: bool}>}>
     */
    public static function progress(): Collection
    {
        return static::query()
            ->join('workouts', 'workouts.id', '=', 'workout_sets.workout_id')
            ->where('workout_sets.kind', 'strength')
            ->where('workout_sets.weight_kg', '>', 0)
            ->orderBy('workouts.performed_on')
            ->orderBy('workout_sets.id')
            ->get(['workout_sets.*', 'workouts.performed_on as performed_on'])
            ->groupBy(fn (WorkoutSet $set) => mb_strtolower(trim($set->exercise)))
            ->map(function (Collection $sets) {
                $best = null;

                $points = $sets
                    ->groupBy(fn (WorkoutSet $set) => Carbon::parse($set->performed_on)->toDateString())
                    ->map(function (Collection $day, string $date) use (&$best) {
                        $top = $day->sortBy([['weight_kg', 'desc'], ['reps', 'desc']])->first();
                        $record = $best !== null && $top->weight_kg > $best;
                        $best = max($best ?? 0, $top->weight_kg);

                        return ['date' => Carbon::parse($date), 'kg' => $top->weight_kg, 'reps' => $top->reps, 'record' => $record];
                    })
                    ->values();

                return ['exercise' => trim($sets->last()->exercise), 'points' => $points];
            });
    }

    /**
     * Heaviest set per exercise, heaviest first.
     *
     * @return Collection<int, WorkoutSet>
     */
    public static function personalBests(): Collection
    {
        return static::with('workout')->where('kind', 'strength')->where('weight_kg', '>', 0)->get()
            ->groupBy(fn (WorkoutSet $set) => mb_strtolower(trim($set->exercise)))
            ->map(fn (Collection $sets) => $sets->sortBy([['weight_kg', 'desc'], ['reps', 'desc']])->first())
            ->sortByDesc('weight_kg')
            ->values();
    }
}
