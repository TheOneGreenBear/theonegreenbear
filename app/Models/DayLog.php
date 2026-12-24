<?php

namespace App\Models;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * What the syncs saw happen on one day: minutes played of a game, episodes watched of a show, or new
 * code in a project. Steam, MyAnimeList and GitHub only say how things stand now, so without this log
 * each day is gone the moment the next one starts. The yearly debrief is built from it.
 */
class DayLog extends Model
{
    protected $fillable = ['day', 'subject_type', 'subject_id', 'amount'];

    protected $attributes = ['amount' => 0];

    /** The game, show or project. Only its id is kept here, so one that is deleted leaves no name behind. */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** Leaves out what the owner has hidden, and anything that no longer exists. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereHasMorph('subject', [SteamGame::class, AnimeEntry::class, GithubRepo::class], fn (Builder $subject) => $subject->visible());
    }

    /**
     * Run a sync's writes, then put on file how far each item moved on, under the day the provider
     * gives. An item seen for the first time is left out: its whole history isn't that day's doing.
     *
     * @template T of Model
     *
     * @param  class-string<T>  $model
     * @param  Closure(T, T): int  $progress  How far an item moved on, from its old and its new version.
     */
    public static function track(string $model, string $dateColumn, Closure $progress, Closure $write): void
    {
        $before = $model::all()->keyBy('id');

        $write();

        foreach ($model::findMany($before->keys()) as $item) {
            $amount = $progress($before[$item->id], $item);

            if ($amount > 0) {
                $log = static::firstOrNew([
                    'day' => ($item->{$dateColumn} ?? now())->toDateString(),
                    'subject_type' => $item->getMorphClass(),
                    'subject_id' => $item->id,
                ]);
                $log->amount += $amount;
                $log->save();
            }
        }
    }
}
