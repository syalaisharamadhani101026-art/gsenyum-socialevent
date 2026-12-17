<?php

namespace App\Mail;

use App\Models\Reservation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ReservationConfirmed extends Mailable
{
    public array $details;

    public string $lookupUrl;

    public function __construct(Reservation $reservation)
    {
        $schedule = $reservation->schedule;
        $this->details = ['title' => $schedule->title,
            'date' => $schedule->date->locale('id')->translatedFormat('l, j F Y'),
            'time' => substr($schedule->start_time, 0, 5).'–'.substr($schedule->end_time, 0, 5).' WIB',
            'quantity' => $reservation->quantity, 'code' => $reservation->code];
        $this->lookupUrl = rtrim(config('app.url'), '/').route('reservations.lookup', absolute: false);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Konfirmasi Reservasi — Grand Senyum Social Event');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.reservations.confirmed');
    }
}
