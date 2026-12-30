<?php

namespace App\Support;

use App\Models\CarDeadline;
use App\Models\ContactMessage;
use App\Models\Discovery;
use App\Models\Favourite;
use App\Models\Reaction;
use App\Models\Recommendation;
use App\Models\ServiceToken;
use App\Models\StationReading;
use App\Models\SyncRun;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Laravel\Passkeys\Passkey;

/**
 * Finished public pages, cached for logged-out visitors (see the CachePublicPage middleware).
 *
 * Every stored page carries a version number. Clearing the cache just bumps the current version,
 * so all old pages are ignored at once; nothing has to be listed or deleted one by one. The
 * version is stored with the page rather than in its key, so a rebuilt page replaces its old copy
 * instead of leaving it behind.
 */
class PageCache
{
    private const VERSION_KEY = 'page-cache:version';

    /** Models whose changes never show on a cached page, so saving them needn't clear it. */
    public const IGNORED_MODELS = [
        CarDeadline::class,
        ContactMessage::class,
        Discovery::class,
        Favourite::class,
        Passkey::class,
        Reaction::class,
        Recommendation::class,
        ServiceToken::class,
        // One arrives every few minutes; the station page catches up when its stored copy runs out.
        StationReading::class,
        SyncRun::class,
        User::class,
    ];

    public static function enabled(): bool
    {
        return (bool) config('site.page_cache.enabled');
    }

    /**
     * One key per page. The path is decoded first, so /about and /%61bout share a copy, and only
     * the page number is taken from the query string.
     */
    public static function key(Request $request): string
    {
        return 'page-cache:'.sha1(implode('|', [
            $request->getSchemeAndHttpHost(),
            $request->decodedPath(),
            (int) $request->query('page', 1),
        ]));
    }

    /**
     * The stored copy of a page, unless the cache has been cleared since it was stored.
     *
     * @return array{version: string, body: string, type: string}|null
     */
    public static function get(string $key): ?array
    {
        $page = Cache::get($key);

        return is_array($page) && ($page['version'] ?? null) === self::version() ? $page : null;
    }

    /** Store a page under the version that was current when it started being built. */
    public static function put(string $key, string $version, string $body, string $type): void
    {
        Cache::put($key, compact('version', 'body', 'type'), config('site.page_cache.seconds'));
    }

    /** Throw away every cached page. */
    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, self::changes() + 1);
    }

    /** Called for every model save or delete: clear the cache unless the model can't affect a page. */
    public static function flushFor(object $model): void
    {
        if (! in_array($model::class, self::IGNORED_MODELS, true)) {
            self::flush();
        }
    }

    /**
     * What a stored page has to match: how often the cache has been cleared, and which release built
     * the page (each has a folder of its own). An older one asks for stylesheets that are gone.
     */
    public static function version(): string
    {
        return self::changes().'@'.base_path();
    }

    private static function changes(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }
}
