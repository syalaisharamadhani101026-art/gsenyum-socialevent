<?php

namespace App\Support;

use App\Jobs\SendReservationRecovery;
use App\Mail\ReservationRecoveryLink;
use App\Models\Reservation;
use App\Models\ReservationRecovery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class ReservationRecoveryAccess
{
    public const RESPONSE = 'Jika data cocok, kami akan mengirim tautan pemulihan ke email pembeli.';

    public function __construct(private ReservationMessaging $messaging) {}

    public function request(#[\SensitiveParameter] string $email): void
    {
        $email = mb_strtolower(trim($email));
        $token = bin2hex(random_bytes(32));
        DB::transaction(function () use ($email, $token): void {
            $recovery = new ReservationRecovery;
            $recovery->forceFill(['token_hash' => hash('sha256', $token), 'email_hash' => hash('sha256', $email),
                'expires_at' => now()->addMinutes(15)])->save();
            SendReservationRecovery::dispatch($recovery->id, $email, $token)
                ->onConnection('reservation_mail')->onQueue('reservation-mail')->beforeCommit();
        });
    }

    public function send(int $id, #[\SensitiveParameter] string $email, #[\SensitiveParameter] string $token): void
    {
        try {
            DB::transaction(function () use ($id, $email, $token): void {
                $recovery = ReservationRecovery::whereKey($id)->lockForUpdate()->firstOrFail();
                if ($recovery->sent_at || $recovery->consumed_at || $recovery->expires_at->lessThanOrEqualTo(now())) {
                    return;
                }
                if (! hash_equals($recovery->token_hash, hash('sha256', $token))
                    || ! hash_equals($recovery->email_hash, hash('sha256', $email))) {
                    throw new RuntimeException('recovery_invalid');
                }
                if (! $recovery->prepared_at) {
                    $matches = Reservation::where('buyer_email', $email)->get(['id', 'buyer_email']);
                    $recovery->reservations()->sync($matches->modelKeys());
                    $recovery->forceFill(['prepared_at' => now()])->save();
                }
                $recipient = $recovery->reservations()->where('buyer_email', $email)->value('buyer_email');
                if (! $recipient) {
                    return;
                }
                if (! $this->messaging->allowed($recipient)) {
                    throw new RuntimeException('mail_not_ready');
                }
                Mail::to($recipient)->send(new ReservationRecoveryLink($token));
                $recovery->forceFill(['sent_at' => now(), 'problem' => null])->save();
            });
        } catch (Throwable) {
            ReservationRecovery::whereKey($id)->whereNull('sent_at')->update(['problem' => 'delivery_failed']);
            throw new RuntimeException('Email pemulihan belum terkirim; periksa konfigurasi SMTP dan worker.');
        }
    }

    public function valid(#[\SensitiveParameter] string $token): bool
    {
        return ReservationRecovery::where('token_hash', hash('sha256', $token))
            ->whereNull('consumed_at')->where('expires_at', '>', now())->exists();
    }

    /** @return array<int>|null */
    public function consume(#[\SensitiveParameter] string $token): ?array
    {
        return DB::transaction(function () use ($token): ?array {
            $recovery = ReservationRecovery::where('token_hash', hash('sha256', $token))->lockForUpdate()->first();
            if (! $recovery || $recovery->consumed_at || $recovery->expires_at->lessThanOrEqualTo(now()) || ! $recovery->prepared_at) {
                return null;
            }
            $ids = $recovery->reservations()->get(['reservations.id', 'buyer_email'])
                ->filter(fn (Reservation $reservation): bool => hash_equals($recovery->email_hash, hash('sha256', mb_strtolower(trim($reservation->buyer_email)))))
                ->modelKeys();
            if ($ids === []) {
                return null;
            }
            $recovery->forceFill(['consumed_at' => now()])->save();

            return $ids;
        }, 3);
    }
}
