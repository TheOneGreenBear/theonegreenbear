<?php

namespace App\Http\Middleware;

use App\Support\PageCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as IlluminateResponse;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves a stored copy of a public page to logged-out visitors, and stores the page the first
 * time it's built. Only use it on pages whose logged-out version is the same for everyone, so
 * not on pages with Livewire components (their state is per visitor).
 *
 * The page is stored in terminate(), once the response is complete: Livewire adds its script
 * tag after the middleware has run, and the cached copy needs it too (it also starts Alpine).
 * That tag carries the visitor's security (CSRF) token, so the token is swapped for a
 * placeholder before storing and for the current visitor's own token when serving: one
 * visitor's token is never handed to another.
 */
class CachePublicPage
{
    /** Query parameters a cached page may have; anything else is built fresh and not stored. */
    private const ALLOWED_QUERY = ['page'];

    private const TOKEN_PLACEHOLDER = '__PAGE_CACHE_CSRF_TOKEN__';

    /** Request attribute holding the cache key of a page to store once it's complete. */
    private const STORE_AS = 'page_cache.store_as';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->cacheable($request)) {
            return $next($request);
        }

        $key = PageCache::key($request);

        if ($cached = Cache::get($key)) {
            return response(str_replace(self::TOKEN_PLACEHOLDER, $this->token($request), $cached['body']), 200, [
                'Content-Type' => $cached['type'],
                'X-Page-Cache' => 'HIT',
            ]);
        }

        $response = $next($request);

        if ($response instanceof IlluminateResponse && $response->getStatusCode() === 200) {
            $request->attributes->set(self::STORE_AS, $key);
            $response->headers->set('X-Page-Cache', 'MISS');
        }

        return $response;
    }

    /** Runs after the response has been sent: store the finished page. */
    public function terminate(Request $request, Response $response): void
    {
        $key = $request->attributes->get(self::STORE_AS);
        $token = $this->token($request);

        if (! $key || $token === '' || ! $response instanceof IlluminateResponse || $response->getStatusCode() !== 200) {
            return;
        }

        Cache::put($key, [
            'body' => str_replace($token, self::TOKEN_PLACEHOLDER, $response->getContent()),
            'type' => $response->headers->get('Content-Type', 'text/html; charset=UTF-8'),
        ], config('site.page_cache.seconds'));
    }

    private function cacheable(Request $request): bool
    {
        return PageCache::enabled()
            && $request->isMethod('GET')
            && ! $request->user()
            && array_diff(array_keys($request->query()), self::ALLOWED_QUERY) === []
            // A one-off message (e.g. "saved") is being shown, so this page isn't the usual one.
            && empty($request->session()->get('_flash.old'));
    }

    private function token(Request $request): string
    {
        return $request->hasSession() ? (string) $request->session()->token() : '';
    }
}
