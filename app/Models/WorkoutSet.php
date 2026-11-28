<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/** One exercise in a workout, e.g. Bench press 3 x 8 @ 60 kg. */
class WorkoutSet extends Model
{
    protected $fillable = ['exercise', 'sets', 'reps', 'weight_kg', 'position'];

    protected function casts(): array
    {
        return ['sets' => 'integer', 'reps' => 'integer', 'weight_kg' => 'float', 'position' => 'integer'];
    }

    public function workout(): BelongsTo
    {
        return $this->belongsTo(Workout::class);
    }

    /** Estimated one-rep max (Epley), used to compare sets with different rep counts. */
    public function estimatedOneRepMax(): float
    {
        return $this->reps <= 1 ? $this->weight_kg : round($this->weight_kg * (1 + $this->reps / 30), 1);
    }

    /**
     * Heaviest set per exercise, heaviest first.
     *
     * @return Collection<int, WorkoutSet>
     */
    public static function personalBests(): Collection
    {
        return static::with('workout')->where('weight_kg', '>', 0)->get()
            ->groupBy(fn (WorkoutSet $set) => mb_strtolower(trim($set->exercise)))
            ->map(fn (Collection $sets) => $sets->sortBy([['weight_kg', 'desc'], ['reps', 'desc']])->first())
            ->sortByDesc('weight_kg')
            ->values();
    }
}
