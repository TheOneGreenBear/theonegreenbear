<?php

namespace App\Http\Controllers;

use App\Models\SteamGame;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GamesController extends Controller
{
    public function __invoke(Request $request): View
    {
        $mostPlayed = SteamGame::visible()->mostPlayed()->get();

        return view('games', [
            'recent' => SteamGame::visible()->recentlyPlayed()->get(),
            'pinned' => SteamGame::visible()->pinned()->get(),
            'mostPlayed' => $mostPlayed,
            'maxMinutes' => max(1, (int) $mostPlayed->max('playtime_forever')),
            'gameCount' => SteamGame::visible()->count(),
            'totalMinutes' => (int) SteamGame::visible()->sum('playtime_forever'),
            'lastSynced' => SteamGame::max('updated_at'),
            'savedIds' => $request->user()?->favourites()->where('favouritable_type', 'game')->pluck('favouritable_id') ?? collect(),
        ]);
    }
}
