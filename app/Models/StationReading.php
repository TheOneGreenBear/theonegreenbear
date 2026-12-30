<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

/** One look at the gauges of the computer the site runs on (see the site:read-gauges command). */
class StationReading extends Model
{
    use Prunable;

    public const UPDATED_AT = null;

    /** How often a reading is taken. */
    public const EVERY_MINUTES = 5;

    /** How long readings are kept; `model:prune` removes anything older. */
    public const KEEP_DAYS = 7;

    protected $fillable = ['temperature', 'processor', 'memory', 'disk', 'up_since'];

    protected function casts(): array
    {
        return ['temperature' => 'float', 'processor' => 'integer', 'memory' => 'integer', 'disk' => 'integer', 'up_since' => 'datetime'];
    }

    /** Whether the next few readings didn't come, so this one no longer says how things are now. */
    public function isStale(): bool
    {
        return $this->created_at->lt(now()->subMinutes(self::EVERY_MINUTES * 4));
    }

    /** How the bear is coping, by the temperature of the processor. */
    public function mood(): string
    {
        return match (true) {
            $this->isStale() => __('The bear is not answering.'),
            $this->temperature === null => __('The bear is keeping quiet about the temperature.'),
            $this->temperature < 45 => __('The bear is asleep.'),
            $this->temperature < 55 => __('The bear is comfortable.'),
            $this->temperature < 65 => __('The bear is working.'),
            $this->temperature < 75 => __('The bear is getting warm.'),
            default => __('The bear is overheating. Someone open a window.'),
        };
    }

    /**
     * How much of the computer is in use, in percent; without the gauges it doesn't have.
     *
     * @return array<string, int>
     */
    public function meters(): array
    {
        return array_filter([
            __('Processor') => $this->processor,
            __('Memory') => $this->memory,
            __('Storage') => $this->disk,
        ], fn (?int $value) => $value !== null);
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(self::KEEP_DAYS));
    }
}
