<?php

namespace App\Mail;

use App\Models\CarDeadline;
use App\Support\CanonicalUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/** Tells the owner that something about the car is about to run out, or just has. */
class CarReminder extends Mailable
{
    use Queueable, SerializesModels;

    /** @param  Collection<int, CarDeadline>  $deadlines */
    public function __construct(public Collection $deadlines) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[Garage] '.$this->deadlines->map(fn (CarDeadline $deadline) => "{$deadline->label()}: {$deadline->when()}")->implode(', '));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.car-reminder', with: ['url' => CanonicalUrl::route('admin.garage')]);
    }
}
