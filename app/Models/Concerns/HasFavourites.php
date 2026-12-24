<?php

namespace App\Models\Concerns;

use App\Models\Favourite;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Something a logged-in visitor can save to their favourites. */
trait HasFavourites
{
    public function favourites(): MorphMany
    {
        return $this->morphMany(Favourite::class, 'favouritable');
    }

    public function isFavouritedBy(?User $user): bool
    {
        return $user !== null && $this->favourites()->where('user_id', $user->id)->exists();
    }

    /** Whether visitors may see this at all; a draft or hidden item can't be saved, listed or named. */
    abstract public function isPubliclyVisible(): bool;

    /** Short label shown in a visitor's favourites list. */
    abstract public function favouriteLabel(): string;

    /** Where the favourites list links to. */
    abstract public function favouriteUrl(): string;
}
