<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Owner curation for synced content: hide an item from the public pages, pin it to the top, or add a
 * short note. The columns aren't in any sync's upsert list, so a sync never resets them.
 */
trait Curatable
{
    public function initializeCuratable(): void
    {
        $this->mergeCasts(['is_hidden' => 'boolean', 'is_pinned' => 'boolean']);
        $this->mergeFillable(['is_hidden', 'is_pinned', 'owner_note']);
    }

    /** Only what the public pages may show. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('is_hidden'), false);
    }

    public function isPubliclyVisible(): bool
    {
        return ! $this->is_hidden;
    }
}
