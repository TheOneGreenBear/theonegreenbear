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

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(self::KEEP_DAYS));
    }
}
