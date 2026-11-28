<?php

namespace App\Http\Controllers;

use App\Models\AnimeEntry;
use App\Models\GithubRepo;
use App\Models\Post;
use App\Models\Setting;
use App\Models\SteamGame;
use App\Models\Workout;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function __invoke(): View
    {
        $nowUpdated = Setting::get('now.updated_on');

        return view('about', [
            'tagline' => Setting::get('about.tagline'),
            'body' => Str::markdown((string) Setting::get('about.body'), ['html_input' => 'escape', 'allow_unsafe_links' => false]),
            'role' => Setting::get('about.role'),
            'location' => Setting::get('about.location'),
            'skills' => Str::of((string) Setting::get('about.skills'))->explode(',')->map(fn ($s) => trim($s))->filter()->values(),
            'now' => Str::markdown((string) Setting::get('now.body'), ['html_input' => 'escape', 'allow_unsafe_links' => false]),
            'nowUpdated' => $nowUpdated ? Carbon::parse($nowUpdated) : null,
            'socials' => Setting::get('socials', []),
            'stats' => array_filter([
                __('Projects') => GithubRepo::visible()->count(),
                __('Games') => SteamGame::visible()->count(),
                __('Anime') => AnimeEntry::visible()->count(),
                __('Posts') => Post::published()->count(),
                __('Workouts') => Workout::count(),
            ]),
        ]);
    }
}
