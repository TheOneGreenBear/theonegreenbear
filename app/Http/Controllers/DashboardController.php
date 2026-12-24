<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Where everyone lands after logging in. Visitors get their own file (favourites, comments,
 * recommendations); the owner goes straight to the admin area.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isOwner()) {
            return to_route('admin.overview');
        }

        $favourites = $user->favourites()->with('favouritable')->latest()->get()
            ->filter(fn ($favourite) => $favourite->favouritable?->isPubliclyVisible())
            ->groupBy('favouritable_type');

        return view('account.dashboard', [
            'user' => $user,
            'favourites' => $favourites,
            'comments' => $user->comments()->with('commentable')->latest()->limit(10)->get(),
            'guestbookEntries' => $user->guestbookEntries()->latest()->limit(5)->get(),
            'recommendations' => $user->recommendations()->latest()->get(),
            'reactionCount' => $user->reactions()->count(),
        ]);
    }
}
