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
     * @param  string  $page  Name of the route where they can do it.
     */
    private function __construct(public readonly string $what, private readonly string $otherwise, private readonly string $page)
    {
        $this->circumstances = [
            __('When: :time UTC', ['time' => now()->utc()->format('j F Y, H:i')]),
            __('Browser: :name', ['name' => DeviceName::from(request()->userAgent())]),
            __('IP address: :address', ['address' => request()->ip()]),
        ];
    }

    /** For the old address: the new one gets a link to confirm it. */
    public static function emailChanged(): self
    {
        return new self(
            __('The email address of your :site account was changed', ['site' => config('app.name')]),
            __('If it was not you, someone else knows your password. The account now goes by the new address, so use the contact form to get it back.'),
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
            ->action($this->page === 'contact' ? __('Contact form') : __('Check your account'), CanonicalUrl::route($this->page));
    }
}
