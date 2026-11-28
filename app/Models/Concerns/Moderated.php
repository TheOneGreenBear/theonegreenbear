<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Visitor-written content that waits for the owner's approval (approved_at) before it goes public.
 * Authors still see their own pending items so they know it was received.
 */
trait Moderated
{
    public function initializeModerated(): void
    {
        $this->mergeCasts(['approved_at' => 'datetime']);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->whereNotNull('approved_at');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('approved_at');
    }

    /** Approved items, plus the given visitor's own pending ones. */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        return $query->where(function (Builder $query) use ($user) {
            $query->whereNotNull('approved_at');

            if ($user) {
                $query->orWhere('user_id', $user->id);
            }
        });
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null;
    }
}
