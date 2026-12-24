<?php

namespace App\Http\Middleware;

use App\Support\ContentSecurityPolicy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Browser security headers for every response, error pages and unknown addresses included. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only promise HTTPS-forever when the live site really is served over HTTPS.
        $https = app()->isProduction() && str_starts_with((string) config('app.url'), 'https://');

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            ...$this->contentSecurityPolicy($response, $https),
            ...($https ? ['Strict-Transport-Security' => 'max-age=31536000; includeSubDomains'] : []),
        ];

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    /** @return array<string, string> */
    private function contentSecurityPolicy(Response $response, bool $https): array
    {
        // Laravel's error page for developers is built from inline scripts.
        if (config('app.debug') && $response->isServerError()) {
            return ['Content-Security-Policy' => ContentSecurityPolicy::BASICS];
        }

        $policy = ContentSecurityPolicy::value($https);

        return config('site.csp_report_only')
            ? ['Content-Security-Policy' => ContentSecurityPolicy::BASICS, 'Content-Security-Policy-Report-Only' => $policy]
            : ['Content-Security-Policy' => $policy];
    }
}
