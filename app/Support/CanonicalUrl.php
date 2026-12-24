<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The one address a page should be known by, whichever way it was reached: on the site's own host
 * and without a query string, except for the page number of a list.
 */
class CanonicalUrl
{
    public static function for(Request $request, int $page = 1): ?string
    {
        $route = $request->route();

        if (! $route?->getName()) {
            return null;
        }

        return self::route($route->getName(), $route->parameters() + ($page > 1 ? ['page' => $page] : []));
    }

    /**
     * A page on the site's own host, never on whatever host name the request claimed to be for.
     * For links in emails.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function route(string $name, array $parameters = []): string
    {
        return rtrim(config('app.url'), '/').route($name, $parameters, absolute: false);
    }
}
