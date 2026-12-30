<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** The version of the site that is running; the deploy script leaves a file with its commit behind. */
final class Release
{
    public static function commit(): ?string
    {
        $commit = trim((string) @file_get_contents(base_path('REVISION')));

        return preg_match('/^[0-9a-f]{7,40}$/', $commit) ? substr($commit, 0, 7) : null;
    }

    /** When it was put in place. */
    public static function updatedAt(): ?Carbon
    {
        $time = @filemtime(base_path('REVISION'));

        return $time ? Carbon::createFromTimestamp($time) : null;
    }
}
