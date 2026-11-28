<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser security headers for every web response.
 *
 * The Content-Security-Policy is deliberately narrow: it blocks framing, plugins and <base> hijacking
 * without restricting scripts, because Livewire, Alpine and Flux rely on inline scripts.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()',
            'Content-Security-Policy' => "base-uri 'self'; frame-ancestors 'self'; object-src 'none'",
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        // Only promise HTTPS-forever when the live site really is served over HTTPS.
        if (app()->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
