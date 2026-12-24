<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cookie;

/**
 * Remembers, in a cookie, that someone has logged in from this browser before, so they are only
 * emailed about browsers that are new. Nothing is kept on the server. The mark is tied to the
 * password: once that changes, every browser is new again.
 */
class KnownBrowser
{
    private const MINUTES = 60 * 24 * 365;

    public static function recognises(User $user): bool
    {
        $mark = request()->cookie(self::cookie($user));

        return is_string($mark) && hash_equals(self::mark($user), $mark);
    }

    public static function remember(User $user): void
    {
        Cookie::queue(self::cookie($user), self::mark($user), self::MINUTES);
    }

    private static function cookie(User $user): string
    {
        return "known_browser_{$user->id}";
    }

    private static function mark(User $user): string
    {
        return hash_hmac('sha256', $user->id.'|'.$user->getAuthPassword(), config('app.key'));
    }
}
