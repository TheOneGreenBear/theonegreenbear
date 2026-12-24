<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Asks for the current password before something that matters. Wrong ones are counted per account
 * over all the forms that ask, so somebody at a borrowed browser can't keep guessing.
 */
trait ChecksPassword
{
    private const PASSWORD_TRIES_PER_MINUTE = 5;

    /** @param  string  $field  The property the password was typed into. */
    protected function checkPassword(string $field): void
    {
        $key = 'password-check:'.Auth::id();

        if (RateLimiter::tooManyAttempts($key, self::PASSWORD_TRIES_PER_MINUTE)) {
            $this->reset($field);

            throw ValidationException::withMessages([
                $field => trans_choice('Too many tries. Wait :count second and try again.|Too many tries. Wait :count seconds and try again.', RateLimiter::availableIn($key)),
            ]);
        }

        RateLimiter::hit($key);
        $this->validateOnly($field, [$field => ['required', 'string', 'current_password']]);
        RateLimiter::clear($key);
    }
}
