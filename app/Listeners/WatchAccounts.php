<?php

namespace App\Listeners;

use App\Notifications\AccountNotice;
use App\Support\KnownBrowser;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\OtherDeviceLogout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Passkeys\Events\PasskeyRegistered;

/**
 * Emails people about changes to who can get into their account. Laravel finds these methods by
 * itself, from the event each one takes.
 */
class WatchAccounts
{
    public function handleLogin(Login $event): void
    {
        // Someone who has just signed up knows, and "remember me" means they were here before.
        $expected = $event->user->wasRecentlyCreated || Auth::viaRemember() || KnownBrowser::recognises($event->user);

        KnownBrowser::remember($event->user);

        if (! $expected) {
            $event->user->tellAboutAccount(AccountNotice::newBrowser());
        }
    }

    /** The password was changed, or everything else was signed out, from this browser. */
    public function handleOtherDeviceLogout(OtherDeviceLogout $event): void
    {
        KnownBrowser::remember($event->user);
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        KnownBrowser::remember($event->user);
        $event->user->tellAboutAccount(AccountNotice::passwordChanged());
    }

    public function handlePasskeyRegistered(PasskeyRegistered $event): void
    {
        $event->user->tellAboutAccount(AccountNotice::passkeyAdded());
    }

    public function handleTwoFactorDisabled(TwoFactorAuthenticationDisabled $event): void
    {
        // Also happens when somebody starts to set it up and doesn't finish.
        if ($event->user->getPrevious()['two_factor_confirmed_at'] ?? null) {
            $event->user->tellAboutAccount(AccountNotice::twoFactorOff());
        }
    }
}
