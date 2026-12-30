<?php

namespace App\Models;

use App\Support\CarManual;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Something done to the car: shown on the garage page, except for the cost (unless switched on) and private notes. */
class LogbookEntry extends Model
{
    public const KINDS = [
        'service' => 'Service',
        'repair' => 'Repair',
        'upgrade' => 'Upgrade',
        'mot' => 'MOT',
        'other' => 'Other',
    ];

    protected $fillable = ['done_on', 'kind', 'title', 'notes', 'parts', 'mileage', 'cost_pence', 'private_notes'];

    protected $attributes = ['parts' => '[]'];

    protected function casts(): array
    {
        return ['done_on' => 'date', 'parts' => 'array', 'mileage' => 'integer', 'cost_pence' => 'integer'];
    }

    public function scopeNewestFirst(Builder $query): void
    {
        $query->latest('done_on')->latest('id');
    }

    public function kindLabel(): string
    {
        return __(self::KINDS[$this->kind] ?? ucfirst($this->kind));
    }

    /**
     * The parts it was about, by key and in the order they were chosen, without any that have since left
     * the car manual.
     *
     * @return array<string, string>
     */
    public function partNames(): array
    {
        $manual = CarManual::parts();

        return collect($this->parts)->filter(fn (string $key) => isset($manual[$key]))->mapWithKeys(fn (string $key) => [$key => $manual[$key]['name']])->all();
    }

    /** "£85" or "£1,249.50". */
    public static function pounds(int $pence): string
    {
        return '£'.number_format($pence / 100, $pence % 100 === 0 ? 0 : 2);
    }
}
