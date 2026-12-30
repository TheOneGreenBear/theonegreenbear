<?php

namespace App\Http\Controllers;

use App\Services\Clearance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Where everyone lands after logging in. Visitors get their own file (clearance, favourites, comments,
 * recommendations). The owner goes straight to the admin area, unless they ask for theirs (?own=1).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isOwner() && ! $request->boolean('own')) {
            return to_route('admin.overview');
        }

        $favourites = $user->favourites()->with('favouritable')->latest()->get()
            ->filter(fn ($favourite) => $favourite->favouritable?->isPubliclyVisible())
            ->groupBy('favouritable_type');

        return view('account.dashboard', [
            'user' => $user,
            'clearance' => Clearance::of($user),
            'favourites' => $favourites,
            'comments' => $user->comments()->with('commentable')->latest()->limit(10)->get(),
            'guestbookEntries' => $user->guestbookEntries()->latest()->limit(5)->get(),
            'recommendations' => $user->recommendations()->latest()->get(),
            'reactionCount' => $user->reactions()->count(),
        ]);
    }
}
