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

        return rtrim(config('app.url'), '/')
            .route($route->getName(), $route->parameters() + ($page > 1 ? ['page' => $page] : []), absolute: false);
    }
}
