<?php

namespace App\Notifications;

use App\Support\CanonicalUrl;
use App\Support\DeviceName;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells someone that something about getting into their account has changed, when, and from which
 * browser and IP address, so they can act if it wasn't them.
 */
class AccountNotice extends Notification
{
    /** @var list<string> */
    private readonly array $circumstances;

    /**
     * @param  string  $what  What happened; also the subject.
     * @param  string  $otherwise  What to do if it wasn't them.
     * @param  string  $button  Leads to the page where they can do it.
     * @param  string  $page  Name of that page's route.
     */
    private function __construct(
        public readonly string $what,
        private readonly string $otherwise,
        private readonly string $button,
        private readonly string $page,
    ) {
        $this->circumstances = [
            __('When: :time UTC', ['time' => now()->utc()->format('j F Y, H:i')]),
            __('Browser: :name', ['name' => DeviceName::from(request()->userAgent())]),
            __('IP address: :address', ['address' => request()->ip()]),
        ];
    }

    public static function newBrowser(): self
    {
        return new self(
            __('Your :site account was used in a new browser', ['site' => config('app.name')]),
            __('If it was not you, change your password now. That signs out every other device.'),
            __('Change password'),
            'user-password.edit',
        );
    }

    public static function passwordChanged(): self
    {
        return new self(
            __('The password of your :site account was changed', ['site' => config('app.name')]),
            __('If it was not you, choose a new one now. That signs out every other device.'),
            __('Choose a new password'),
            'password.request',
        );
    }

    public static function passkeyAdded(): self
    {
        return new self(
            __('A passkey was added to your :site account', ['site' => config('app.name')]),
            __('If it was not you, remove it now and then change your password.'),
            __('Your passkeys'),
            'passkeys.edit',
        );
    }

    public static function twoFactorOff(): self
    {
        return new self(
            __('Two-factor authentication was turned off for your :site account', ['site' => config('app.name')]),
            __('If it was not you, change your password now and turn it back on.'),
            __('Change password'),
            'user-password.edit',
        );
    }

    /** For the old address: the new one gets a link to confirm it. */
    public static function emailChanged(): self
    {
        return new self(
            __('The email address of your :site account was changed', ['site' => config('app.name')]),
            __('If it was not you, someone else knows your password. The account now goes by the new address, so use the contact form to get it back.'),
            __('Contact form'),
            'contact',
        );
    }

    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->subject($this->what)
            ->line($this->what.'.')
            ->lines($this->circumstances)
            ->line(__('If this was you, there is nothing to do.').' '.$this->otherwise)
            ->action($this->button, CanonicalUrl::route($this->page));
    }
}
