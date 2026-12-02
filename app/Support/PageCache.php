<?php

namespace App\Support;

use App\Models\ContactMessage;
use App\Models\ServiceToken;
use App\Models\SyncRun;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Finished public pages, cached for logged-out visitors (see the CachePublicPage middleware).
 *
 * Every cached page's key includes a version number. Clearing the cache just bumps the version,
 * so all old pages are ignored at once and expire on their own; nothing has to be listed or
 * deleted one by one.
 */
class PageCache
{
    private const VERSION_KEY = 'page-cache:version';

    /** Models whose changes never show on a cached page, so saving them needn't clear it. */
    public const IGNORED_MODELS = [
        ContactMessage::class,
        ServiceToken::class,
        SyncRun::class,
        User::class,
    ];

    public static function enabled(): bool
    {
        return (bool) config('site.page_cache.enabled');
    }

    public static function key(Request $request): string
    {
        return 'page-cache:'.self::version().':'.sha1($request->fullUrl());
    }

    /** Throw away every cached page. */
    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
    }

    /** Called for every model save or delete: clear the cache unless the model can't affect a page. */
    public static function flushFor(object $model): void
    {
        if (! in_array($model::class, self::IGNORED_MODELS, true)) {
            self::flush();
        }
    }

    private static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }
}
