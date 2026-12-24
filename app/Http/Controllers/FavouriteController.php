<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Plain-form favourite toggle for long card grids (anime, games), where a Livewire component per
 * card would be heavy. Posts and projects use the Livewire favourite button instead.
 */
class FavouriteController extends Controller
{
    public function __invoke(Request $request, string $type, int $id): RedirectResponse
    {
        $model = Relation::getMorphedModel($type);
        abort_unless($model, 404);

        $item = $model::findOrFail($id);
        abort_unless($item->isPubliclyVisible(), 404);

        $user = $request->user();

        $existing = $item->favourites()->where('user_id', $user->id)->first();
        $existing ? $existing->delete() : $item->favourites()->create(['user_id' => $user->id]);

        return back()->with('favourite_status', $existing
            ? __('Removed :name from your favourites.', ['name' => $item->favouriteLabel()])
            : __('Saved :name to your favourites.', ['name' => $item->favouriteLabel()]));
    }
}
