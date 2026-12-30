<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** The day something about the car runs out. Only the owner sees these; site:car-reminders emails them in time. */
class CarDeadline extends Model
{
    public const NAMES = [
        'mot' => 'MOT',
        'service' => 'Service',
        'tax' => 'Road tax',
        'insurance' => 'Insurance',
    ];

    /** A reminder goes out this many days before the date, and one more when it has gone by. */
    private const REMIND_AT = [-1, 1, 7, 30];

    protected $primaryKey = 'name';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['name', 'due_on', 'reminded_at'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'reminded_at' => 'integer'];
    }

    protected static function booted(): void
    {
        // A new date starts its own round of reminders.
        static::saving(function (CarDeadline $deadline) {
            if ($deadline->isDirty('due_on')) {
                $deadline->reminded_at = null;
            }
        });
    }

    /** Close enough for the first reminder, or gone by. */
    public function scopeNear(Builder $query): void
    {
        $query->whereDate('due_on', '<=', self::today()->addDays(max(self::REMIND_AT)));
    }

    public function label(): string
    {
        return __(self::NAMES[$this->name] ?? ucfirst($this->name));
    }

    /** Whole days until the date: 0 on the day itself, negative after it. */
    public function daysLeft(): int
    {
        return (int) self::today()->diffInDays($this->due_on);
    }

    /** "in 12 days", "today" or "3 days ago". */
    public function when(): string
    {
        $days = $this->daysLeft();

        return match (true) {
            $days === 0 => __('today'),
            $days === 1 => __('tomorrow'),
            $days > 1 => __('in :count days', ['count' => $days]),
            default => trans_choice('{1} :count day ago|[2,*] :count days ago', -$days),
        };
    }

    /**
     * The reminder this date is up to, as one of REMIND_AT, or null when that one was sent already or it's
     * too early. If the site was down on the day itself, the reminder goes out late rather than never.
     */
    public function reminderDue(): ?int
    {
        $reached = collect(self::REMIND_AT)->first(fn (int $days) => $this->daysLeft() <= $days);

        return $reached !== null && ($this->reminded_at === null || $reached < $this->reminded_at) ? $reached : null;
    }

    /**
     * When it runs out next, after one done on this day; null when that says nothing new, as with an old
     * entry added for the record. An MOT done in the last month before it runs out keeps its date.
     */
    public static function nextAfter(string $name, Carbon $doneOn): ?Carbon
    {
        $current = self::find($name)?->due_on;
        $next = $doneOn->copy()->addYearNoOverflow();

        if ($name === 'mot') {
            $keepsDate = $current && $doneOn->lte($current) && $doneOn->gt($current->copy()->subMonthNoOverflow());
            $next = $keepsDate ? $current->copy()->addYearNoOverflow() : $next->subDay();
        }

        return $next->gt(self::today()) && (! $current || $next->gt($current)) ? $next : null;
    }

    /** The date where the car is: the site's own clock runs on UTC. */
    private static function today(): Carbon
    {
        return Carbon::parse(now(config('site.timezone'))->toDateString());
    }
}
