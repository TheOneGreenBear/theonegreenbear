<?php

namespace App\Models\Concerns;

use App\Models\Reaction;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Something a logged-in visitor can react to with one of Reaction::TYPES. */
trait HasReactions
{
    public function reactions(): MorphMany
    {
        return $this->morphMany(Reaction::class, 'reactable');
    }

    /**
     * Count per reaction type, every type present (zero when unused).
     *
     * @return array<string, int>
     */
    public function reactionCounts(): array
    {
        $counts = $this->reactions()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');

        return collect(Reaction::TYPES)->mapWithKeys(fn ($label, $type) => [$type => (int) ($counts[$type] ?? 0)])->all();
    }
}
