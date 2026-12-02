<?php

namespace App\Http\Controllers;

use App\Models\AnimeEntry;
use App\Models\GithubRepo;
use App\Models\Post;
use App\Models\ProviderSnapshot;
use App\Models\Setting;
use App\Models\SteamGame;
use App\Models\Workout;
use App\Services\ActivityFeed;
use App\Services\Spotify\Listening;
use App\Services\Spotify\SpotifyClient;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(ActivityFeed $feed): View
    {
        return view('welcome', [
            'activity' => $feed->latest(8),
            'lastPlayed' => SteamGame::visible()->whereNotNull('last_played_at')->latest('last_played_at')->first(),
            'nowWatching' => AnimeEntry::visible()->where('status', 'watching')->latest('list_updated_at')->first(),
            'listening' => Listening::current(ProviderSnapshot::for(SpotifyClient::PROVIDER)),
            'latestProject' => GithubRepo::visible()->latest('pushed_at')->first(),
            'latestPost' => Post::published()->latest('published_at')->first(),
            'lastWorkout' => Workout::latest('performed_on')->first(),
            'about' => [
                'tagline' => Setting::get('about.tagline'),
                'body' => Setting::get('about.body'),
            ],
            'socials' => Setting::get('socials', []),
        ]);
    }
}
