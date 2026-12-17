<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ReservationRecoveryLink extends Mailable
{
    public string $recoveryUrl;

    public function __construct(#[\SensitiveParameter] string $token)
    {
        $this->recoveryUrl = rtrim(config('app.url'), '/').route('reservations.recovery.show', ['token' => $token], absolute: false);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pemulihan Kode Reservasi — Grand Senyum Social Event');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.reservations.recovery');
    }
}
