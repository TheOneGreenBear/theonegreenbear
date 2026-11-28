<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workout extends Model
{
    public const FOCUSES = [
        'push' => 'Push',
        'pull' => 'Pull',
        'legs' => 'Legs',
        'upper' => 'Upper',
        'lower' => 'Lower',
        'full' => 'Full body',
        'cardio' => 'Cardio',
        'other' => 'Other',
    ];

    protected $fillable = ['performed_on', 'title', 'focus', 'duration_minutes', 'notes'];

    protected function casts(): array
    {
        return ['performed_on' => 'date', 'duration_minutes' => 'integer'];
    }

    public function sets(): HasMany
    {
        return $this->hasMany(WorkoutSet::class)->orderBy('position');
    }

    public function focusLabel(): string
    {
        return self::FOCUSES[$this->focus] ?? ucfirst($this->focus);
    }

    /** Total weight moved: sets x reps x kg over every exercise. */
    public function volumeKg(): float
    {
        return (float) $this->sets->sum(fn (WorkoutSet $set) => $set->sets * $set->reps * $set->weight_kg);
    }
}
