<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Checks a Cloudflare Turnstile token with Cloudflare. Passes when Turnstile isn't configured, so
 * local development and tests work without keys.
 */
class Turnstile implements ValidationRule
{
    public const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /** Run even when the token is missing or empty; otherwise leaving it out would skip the check. */
    public bool $implicit = true;

    public static function enabled(): bool
    {
        return filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key'));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::enabled()) {
            return;
        }

        if (! is_string($value) || $value === '') {
            $fail(__('Please complete the check that you are not a robot.'));

            return;
        }

        try {
            $passed = Http::asForm()->timeout(10)->post(self::VERIFY_URL, [
                'secret' => config('services.turnstile.secret_key'),
                'response' => $value,
                'remoteip' => request()->ip(),
            ])->json('success') === true;
        } catch (\Throwable $e) {
            // Cloudflare unreachable: let people through rather than lock everyone out; the rate
            // limits still apply.
            Log::warning('Turnstile check could not reach Cloudflare', ['error' => $e->getMessage()]);

            return;
        }

        if (! $passed) {
            $fail(__('The robot check failed. Please try again.'));
        }
    }
}
