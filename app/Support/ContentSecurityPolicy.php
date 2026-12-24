<?php

namespace App\Support;

use App\Rules\Turnstile;
use Flux\AssetManager;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;

/**
 * The Content-Security-Policy: tells the browser what a page may load and run, so that anything
 * slipped into a page can't run as a script or send data somewhere else.
 *
 * Scripts have to be files served by this site. Inline <script> blocks and onclick="…" style
 * attributes don't run at all; put the code in resources/js (tests/Unit/InlineScriptsTest.php
 * catches slips). Two things weaken this on purpose:
 *
 * - 'unsafe-eval' for scripts: Alpine, which Livewire and Flux are built on, needs it to run the
 *   expressions in x-… attributes.
 * - 'unsafe-inline' for styles: many elements set their own colour, width or delay.
 */
class ContentSecurityPolicy
{
    /** The part that is safe to enforce even while the rest is only being tried out. */
    public const BASICS = "base-uri 'self'; frame-ancestors 'self'; object-src 'none'";

    private const TURNSTILE_HOST = 'https://challenges.cloudflare.com';

    /** @param  bool  $https  Also load any http:// address over https:// instead. */
    public static function value(bool $https): string
    {
        $turnstile = Turnstile::enabled() ? [self::TURNSTILE_HOST] : [];
        // "npm run dev" serves scripts, styles and fonts from its own address, and reloads over a websocket.
        $vite = Vite::isRunningHot() ? ['http:', 'ws:'] : [];

        $rules = [
            'default-src' => ["'self'", ...$vite],
            'script-src' => ["'self'", "'unsafe-eval'", self::fluxAppearanceHash(), self::cloudflareNonce(), ...$turnstile, ...$vite],
            'style-src' => ["'self'", "'unsafe-inline'", ...$vite],
            // Cover art comes from Steam, MyAnimeList and Spotify, and posts can show images from anywhere.
            'img-src' => ["'self'", 'data:', 'https:', ...$vite],
            'frame-src' => $turnstile ?: ["'none'"],
            'form-action' => ["'self'"],
        ];

        $policy = collect($rules)->map(fn (array $sources, string $rule) => $rule.' '.implode(' ', $sources))->implode('; ');

        return $policy.'; '.self::BASICS.($https ? '; upgrade-insecure-requests' : '');
    }

    /** Lets Flux's own inline script run (it sets light or dark mode before the admin area appears). */
    private static function fluxAppearanceHash(): string
    {
        preg_match('/<script[^>]*>(.*?)<\/script>/s', AssetManager::fluxAppearance(), $script);

        return "'sha256-".base64_encode(hash('sha256', $script[1] ?? '', binary: true))."'";
    }

    /**
     * Nothing on the site uses this. Cloudflare reads it from the header and puts it on the scripts it
     * adds to pages itself (its bot checks), which would otherwise be blocked.
     */
    private static function cloudflareNonce(): string
    {
        return "'nonce-".Str::random(32)."'";
    }
}
