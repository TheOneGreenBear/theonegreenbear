<?php

namespace App\Http\Middleware;

use App\Support\PageCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as IlluminateResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves a stored copy of a public page to logged-out visitors, and stores the page the first
 * time it's built. Only use it on pages whose logged-out version is the same for everyone, so
 * not on pages with Livewire components (their state is per visitor).
 *
 * A page with any query string is built fresh and never stored, so made-up addresses can't fill
 * the cache. Lists split into numbered pages use "page-cache:paginated", which also stores ?page=2
 * and so on; their controllers answer 404 past the last page, and only real pages are stored.
 *
 * The page is stored in terminate(), once the response is complete: Livewire adds its script
 * tag after the middleware has run, and the cached copy needs it too (it also starts Alpine).
 * That tag carries the visitor's security (CSRF) token, so the token is swapped for a
 * placeholder before storing and for the current visitor's own token when serving: one
 * visitor's token is never handed to another.
 */
class CachePublicPage
{
    private const TOKEN_PLACEHOLDER = '__PAGE_CACHE_CSRF_TOKEN__';

    /** Request attribute holding the key and version of a page to store once it's complete. */
    private const STORE_AS = 'page_cache.store_as';

    public function handle(Request $request, Closure $next, string $paginated = ''): Response
    {
        if (! $this->cacheable($request, $paginated === 'paginated')) {
            return $next($request);
        }

        $key = PageCache::key($request);
        $version = PageCache::version();

        if ($cached = PageCache::get($key)) {
            return response(str_replace(self::TOKEN_PLACEHOLDER, $this->token($request), $cached['body']), 200, [
                'Content-Type' => $cached['type'],
                'X-Page-Cache' => 'HIT',
            ]);
        }

        $response = $next($request);

        if ($response instanceof IlluminateResponse && $response->getStatusCode() === 200) {
            $request->attributes->set(self::STORE_AS, [$key, $version]);
            $response->headers->set('X-Page-Cache', 'MISS');
        }

        return $response;
    }

    /** Runs after the response has been sent: store the finished page. */
    public function terminate(Request $request, Response $response): void
    {
        [$key, $version] = $request->attributes->get(self::STORE_AS, [null, null]);
        $token = $this->token($request);

        if (! $key || $token === '' || ! $response instanceof IlluminateResponse || $response->getStatusCode() !== 200) {
            return;
        }

        PageCache::put(
            $key,
            $version,
            body: str_replace($token, self::TOKEN_PLACEHOLDER, $response->getContent()),
            type: $response->headers->get('Content-Type', 'text/html; charset=UTF-8'),
        );
    }

    private function cacheable(Request $request, bool $paginated): bool
    {
        return PageCache::enabled()
            && $request->isMethod('GET')
            && ! $request->user()
            && ($request->query() === [] || ($paginated && $this->hasOnlyPageNumber($request)))
            // A one-off message (e.g. "saved") is being shown, so this page isn't the usual one.
            && empty($request->session()->get('_flash.old'));
    }

    /** Whether the query string is exactly one plain page number (?page=2, not ?page=02 or ?page[]=2). */
    private function hasOnlyPageNumber(Request $request): bool
    {
        return array_keys($request->query()) === ['page']
            && is_string($request->query('page'))
            && preg_match('/^[1-9]\d{0,5}$/', $request->query('page')) === 1;
    }

    private function token(Request $request): string
    {
        return $request->hasSession() ? (string) $request->session()->token() : '';
    }
}
