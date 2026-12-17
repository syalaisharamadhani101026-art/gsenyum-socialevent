<?php

namespace App\Support;

use App\Jobs\SendReservationConfirmation;
use App\Mail\ReservationConfirmed;
use App\Models\Reservation;
use App\Models\ReservationEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class ReservationMessaging
{
    public function recordConfirmation(Reservation $reservation): void
    {
        try {
            DB::transaction(function () use ($reservation): void {
                $email = ReservationEmail::firstOrCreate(['reservation_id' => $reservation->id]);
                DB::afterCommit(fn () => $this->queueConfirmation($email->id));
            });
        } catch (Throwable) {
            DB::afterCommit(fn () => Log::warning('Reservation confirmation outbox unavailable.', ['reservation_id' => $reservation->id]));
        }
    }

    public function allowed(string $email): bool
    {
        if (! config('reservation_mail.enabled')) {
            return false;
        }
        $mailer = config('mail.default');
        if ($mailer !== 'smtp' && ! (app()->environment('testing') && $mailer === 'array')) {
            return false;
        }

        return in_array(mb_strtolower(trim($email)), config('reservation_mail.sandbox_recipients'), true);
    }

    public function queueConfirmation(int $id): void
    {
        try {
            DB::transaction(function () use ($id): void {
                $email = ReservationEmail::whereKey($id)->lockForUpdate()->firstOrFail();
                if ($email->queued_at || $email->sent_at) {
                    return;
                }
                if (! $this->allowed($email->reservation->buyer_email)) {
                    $email->forceFill(['status' => 'blocked', 'problem' => 'mail_not_ready'])->save();

                    return;
                }
                SendReservationConfirmation::dispatch($email->id)->onConnection('reservation_mail')->onQueue('reservation-mail')->beforeCommit();
                $email->forceFill(['status' => 'queued', 'queued_at' => now(), 'problem' => null])->save();
            }, 3);
        } catch (Throwable) {
            Log::warning('Reservation confirmation queue unavailable.', ['reservation_email_id' => $id]);
        }
    }

    public function sendConfirmation(int $id): void
    {
        try {
            DB::transaction(function () use ($id): void {
                $email = ReservationEmail::whereKey($id)->lockForUpdate()->firstOrFail();
                if ($email->sent_at) {
                    return;
                }
                $reservation = $email->reservation->load('schedule');
                if (! $this->allowed($reservation->buyer_email)) {
                    throw new RuntimeException('mail_not_ready');
                }
                if ($reservation->status !== 'confirmed' || ! $reservation->paid_at
                    || $reservation->tickets()->whereNotNull('code')->count() !== $reservation->quantity) {
                    throw new RuntimeException('confirmation_not_valid');
                }
                Mail::to($reservation->buyer_email)->send(new ReservationConfirmed($reservation));
                $email->forceFill(['status' => 'sent', 'sent_at' => now(), 'problem' => null])->save();
            });
        } catch (Throwable) {
            ReservationEmail::whereKey($id)->whereNull('sent_at')->update(['problem' => 'delivery_failed']);
            throw new RuntimeException('Email konfirmasi belum terkirim; periksa konfigurasi SMTP dan worker.');
        }
    }
}
