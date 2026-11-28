<?php

namespace App\Livewire\Concerns;

/**
 * For admin components: checks the viewer is the site owner on every request, including the
 * Livewire update calls after the page has loaded, not just when the route is first opened.
 */
trait OwnerOnly
{
    public function bootOwnerOnly(): void
    {
        abort_unless(auth()->user()?->isOwner(), 403);
    }
}
