<?php

namespace App\Support;

use App\Models\Setting;

/** The public pages, for everything that lists them: quick search and the sitemap. */
class SitePages
{
    /** Route => name and what's there. */
    private const PAGES = [
        'home' => ['Home', 'Back to the start'],
        'about' => ['About', 'Who I am and what I\'m up to now'],
        'projects' => ['Projects', 'Things I\'ve built'],
        'blog.index' => ['Blog', 'Notes, write-ups and the odd rant'],
        'games' => ['Games', 'What I\'ve been playing'],
        'anime' => ['Anime', 'What I\'m watching and what I\'ve watched'],
        'spotify' => ['Spotify', 'What I\'m listening to'],
        'gym' => ['Gym', 'Sessions, lifts and personal bests'],
        'garage' => ['Garage', 'My Jaguar XF in 3D, with a fault finder'],
        'debrief' => ['Debrief', 'The year in review'],
        'uses' => ['Uses', 'Hardware, software and desk kit'],
        'station' => ['Field station', 'The computer this site runs on'],
        'guestbook' => ['Guestbook', 'Leave a note'],
        'contact' => ['Contact', 'Send me a message'],
        'privacy' => ['Privacy', 'What this site knows about you'],
    ];

    /** @return array<string, array{string, string}> The pages that are switched on. */
    public static function all(): array
    {
        return Setting::get('station.enabled') ? self::PAGES : array_diff_key(self::PAGES, ['station' => true]);
    }
}
