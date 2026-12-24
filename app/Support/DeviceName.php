<?php

namespace App\Support;

/** Turns what a browser says about itself into something a person recognises, such as "Firefox on Windows". */
class DeviceName
{
    /** Most browsers also mention the ones they descend from, so the order matters. */
    private const BROWSERS = [
        'Edge' => '~\bEdg(e|A|iOS)?/~',
        'Opera' => '~\bOPR/~',
        'Samsung Internet' => '~\bSamsungBrowser/~',
        'Firefox' => '~\b(Firefox|FxiOS)/~',
        'Chrome' => '~\b(Chrome|CriOS)/~',
        'Safari' => '~\bSafari/~',
    ];

    private const SYSTEMS = [
        'iPhone' => '~\biPhone\b~',
        'iPad' => '~\biPad\b~',
        'Android' => '~\bAndroid\b~',
        'Windows' => '~\bWindows\b~',
        'Mac' => '~\bMacintosh\b~',
        'ChromeOS' => '~\bCrOS\b~',
        'Linux' => '~\bLinux\b~',
    ];

    public static function from(?string $userAgent): string
    {
        $browser = self::firstMatch(self::BROWSERS, $userAgent) ?? __('Unknown browser');
        $system = self::firstMatch(self::SYSTEMS, $userAgent);

        return $system ? __(':browser on :system', ['browser' => $browser, 'system' => $system]) : $browser;
    }

    /** @param  array<string, string>  $patterns */
    private static function firstMatch(array $patterns, ?string $text): ?string
    {
        return collect($patterns)->search(fn (string $pattern) => preg_match($pattern, (string) $text) === 1) ?: null;
    }
}
