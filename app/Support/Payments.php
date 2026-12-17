<?php

namespace App\Support;

use App\Exceptions\PaymentProblem;
use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class Payments
{
    public function __construct(private MidtransGateway $gateway, private RevenuePosting $posting, private ReservationMessaging $messaging) {}

    public function checkout(Reservation $reservation): PaymentAttempt
    {
        $this->gateway->assertConfigured();
        $active = $reservation->payments()->whereNull('closed_at')->whereNull('paid_at')->latest('id')->first();
        if ($active && ! ($active->status === 'creating' && $active->creation_claimed_at->greaterThan(now()->subSeconds(30)))) {
            $this->reconcile($active);
        }

        [$attempt, $create] = DB::transaction(function () use ($reservation): array {
            EventSchedule::whereKey($reservation->event_schedule_id)->lockForUpdate()->firstOrFail();
            $order = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if ($order->effectiveStatus() !== 'pending' || $order->paid_at || $order->seat_released_at) {
                throw new PaymentProblem('Reservasi ini tidak dapat dibayar. Periksa detail reservasi Anda.');
            }
            if ($order->total <= 0) {
                throw new PaymentProblem('Pembayaran Sandbox memerlukan total reservasi lebih dari Rp0. Hubungi admin.');
            }
            $attempt = $order->payments()->whereNull('closed_at')->whereNull('paid_at')->lockForUpdate()->latest('id')->first();
            if ($attempt) {
                if ($attempt->snap_token && $attempt->page_expires_at->isFuture()) {
                    return [$attempt, false];
                }
                if ($attempt->status !== 'unknown' || $attempt->creation_claimed_at->greaterThan(now()->subSeconds(30))
                    || now()->diffInSeconds($attempt->page_expires_at, false) < 360 || $attempt->provider_status !== 'not_found') {
                    throw new PaymentProblem('Pembayaran sedang diproses atau belum pasti. Gunakan Periksa Status Pembayaran; kursi tetap ditahan.');
                }
                // Recover a lost Snap response using the SAME order, only after Get Status returned 404.
                $attempt->forceFill(['status' => 'creating', 'problem' => null, 'creation_claimed_at' => now()])->save();

                return [$attempt, true];
            }
            if (now()->diffInSeconds($order->expires_at, false) < 360) {
                throw new PaymentProblem('Sisa waktu penahanan kursi tidak cukup untuk membuka pembayaran (minimal 6 menit). Buat reservasi baru setelah pesanan ini kedaluwarsa.');
            }
            $minutes = (int) floor((now()->diffInSeconds($order->expires_at, false) - 30) / 60);
            $attempt = new PaymentAttempt;
            $attempt->forceFill([
                'reservation_id' => $order->id, 'order_id' => 'GSH-'.strtoupper(bin2hex(random_bytes(16))),
                'amount' => $order->total, 'currency' => 'IDR', 'status' => 'creating',
                'environment' => $this->gateway->environment(), 'advance_status' => 'waiting_payment', 'revenue_status' => 'waiting_payment',
                'creation_started_at' => now(), 'creation_claimed_at' => now(), 'page_expires_at' => now()->addMinutes($minutes),
            ])->save();
            $order->forceFill(['payment_hold' => true])->save();

            return [$attempt, true];
        }, 3);

        if (! $create) {
            return $attempt;
        }
        try {
            $snap = $this->gateway->create($attempt);
        } catch (PaymentProblem $exception) {
            $this->uncertain($attempt, 'create_unconfirmed');
            throw $exception;
        }

        return DB::transaction(function () use ($attempt, $snap): PaymentAttempt {
            $locked = PaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            $locked->forceFill(['snap_token' => $snap['token'], 'redirect_url' => $snap['redirect_url']]);
            if (! $locked->paid_at && ! $locked->closed_at) {
                $locked->status = 'pending';
                $locked->problem = null;
            }
            $locked->save();

            return $locked;
        }, 3);
    }

    public function reconcile(PaymentAttempt $attempt): PaymentAttempt
    {
        try {
            if ($attempt->environment !== 'unknown' && $attempt->environment !== $this->gateway->environment()) {
                throw new PaymentProblem('Lingkungan pembayaran berbeda dari gateway aktif. Pembayaran perlu ditinjau admin.');
            }
            $data = $this->gateway->status($attempt);
            if ($data !== null) {
                $this->assertMatches($attempt, $data);
            }
            // Local time alone never releases seats. Force expiry, then independently read status again.
            if (! $attempt->paid_at && ! $attempt->closed_at && $attempt->page_expires_at->lessThanOrEqualTo(now())
                && ! in_array($data['transaction_status'] ?? null, ['settlement', 'capture', 'expire'], true)) {
                $this->gateway->expire($attempt);
                $data = $this->gateway->status($attempt);
                if ($data !== null) {
                    $this->assertMatches($attempt, $data);
                }
            }
            if ($data === null) {
                return $this->uncertain($attempt, 'not_found', 'not_found');
            }

            $verified = $this->applyVerified($attempt, $data);
            $this->posting->process($verified);

            return $verified->fresh();
        } catch (PaymentProblem $exception) {
            $this->uncertain($attempt, 'verification_unconfirmed');
            throw $exception;
        }
    }

    public function cancel(PaymentAttempt $attempt): PaymentAttempt
    {
        $result = Cache::lock('payment-cancellation:'.$attempt->id, 120)->get(fn (): PaymentAttempt => $this->cancelLocked($attempt));
        if (! $result instanceof PaymentAttempt) {
            throw new PaymentProblem('Pembatalan sedang diproses. Tunggu hasilnya lalu periksa status kembali.');
        }

        return $result;
    }

    private function cancelLocked(PaymentAttempt $attempt): PaymentAttempt
    {
        $attempt = PaymentAttempt::with('reservation.schedule')->findOrFail($attempt->id);
        if ($attempt->listingStatus() === 'success' || $attempt->closed_at) {
            return $attempt;
        }
        if (! $attempt->canAdminCancel()) {
            throw new PaymentProblem('Pembayaran belum dapat dibatalkan. Batas bayar atau waktu selesai acara harus sudah lewat, dan pembayaran belum lunas.');
        }
        $this->gateway->assertConfigured();
        if ($attempt->environment !== $this->gateway->environment()) {
            throw new PaymentProblem('Lingkungan pembayaran berbeda dari gateway aktif.');
        }
        try {
            $data = $this->gateway->status($attempt);
            if ($data !== null) {
                $this->assertMatches($attempt, $data);
            }
            $current = $attempt->fresh();
            if ($current->paid_at || $current->closed_at) {
                return $current;
            }
            if (in_array($data['transaction_status'] ?? null, ['settlement', 'capture', 'refund', 'partial_refund', 'chargeback', 'partial_chargeback', 'expire'], true)) {
                return $this->applyCancellationStatus($attempt, $data, ($data['transaction_status'] ?? '') === 'expire');
            }
            if ($data !== null) {
                if (($data['transaction_status'] ?? '') === 'authorize') {
                    $this->gateway->cancelTransaction($attempt);
                } else {
                    $this->gateway->expire($attempt);
                }
                $data = $this->gateway->status($attempt);
                if ($data !== null) {
                    $this->assertMatches($attempt, $data);
                    if (in_array($data['transaction_status'] ?? null, ['settlement', 'capture', 'refund', 'partial_refund', 'chargeback', 'partial_chargeback', 'expire'], true)) {
                        return $this->applyCancellationStatus($attempt, $data, ($data['transaction_status'] ?? '') === 'expire');
                    }
                }
            }
            $current = $attempt->fresh();
            if ($current->paid_at || $current->closed_at) {
                return $current;
            }
            $sessionClosed = $this->gateway->cancelSession($attempt);
            $data = $this->gateway->status($attempt);
            if ($data !== null) {
                $this->assertMatches($attempt, $data);
                if (in_array($data['transaction_status'] ?? null, ['settlement', 'capture', 'refund', 'partial_refund', 'chargeback', 'partial_chargeback', 'expire'], true)) {
                    return $this->applyCancellationStatus($attempt, $data, ($data['transaction_status'] ?? '') === 'expire');
                }
                if ($sessionClosed && in_array($data['transaction_status'] ?? null, ['cancel', 'deny', 'failure'], true)) {
                    return $this->applyCancellationStatus($attempt, $data, true);
                }
                $this->applyCancellationStatus($attempt, $data, false);
            } elseif ($sessionClosed) {
                return $this->closeCancelledSession($attempt);
            }

            return $data === null ? $this->uncertain($attempt, 'not_found', 'not_found') : $this->uncertain($attempt, 'cancellation_unconfirmed');
        } catch (PaymentProblem $exception) {
            $current = $attempt->fresh();
            if ($current->paid_at || $current->closed_at) {
                return $current;
            }
            $this->uncertain($attempt, 'cancellation_unconfirmed');
            throw $exception;
        }
    }

    private function applyCancellationStatus(PaymentAttempt $attempt, array $data, bool $closed): PaymentAttempt
    {
        $verified = $this->applyVerified($attempt, $data, $closed);
        $this->posting->process($verified);

        return $verified->fresh();
    }

    private function closeCancelledSession(PaymentAttempt $attempt): PaymentAttempt
    {
        return DB::transaction(function () use ($attempt): PaymentAttempt {
            EventSchedule::whereKey($attempt->reservation->event_schedule_id)->lockForUpdate()->firstOrFail();
            $reservation = Reservation::whereKey($attempt->reservation_id)->lockForUpdate()->firstOrFail();
            $payment = PaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if ($payment->paid_at || $payment->closed_at) {
                return $payment;
            }
            $payment->forceFill(['status' => 'failed', 'closed_at' => now(), 'verified_at' => now(),
                'provider_status' => 'snap_cancelled', 'problem' => 'snap_cancelled'])->save();
            $this->releaseClosedReservation($reservation, $payment, true);

            return $payment;
        }, 3);
    }

    public function assertMatches(PaymentAttempt $attempt, array $data): void
    {
        $amount = $data['gross_amount'] ?? null;
        if (($data['order_id'] ?? null) !== $attempt->order_id || ! is_scalar($amount)
            || ! preg_match('/^([0-9]+)(?:\.0{1,2})?$/D', (string) $amount, $matches)
            || ltrim($matches[1], '0') !== ltrim((string) $attempt->amount, '0')
            || (isset($data['currency']) && $data['currency'] !== $attempt->currency)) {
            throw new PaymentProblem('Data pembayaran tidak cocok. Kursi tetap ditahan untuk pemeriksaan admin.');
        }
    }

    private function uncertain(PaymentAttempt $attempt, string $problem, ?string $providerStatus = null): PaymentAttempt
    {
        PaymentAttempt::whereKey($attempt->id)->where('creation_claimed_at', $attempt->creation_claimed_at)
            ->whereNull('paid_at')->whereNull('closed_at')->update([
                'status' => 'unknown', 'problem' => $problem,
                ...($providerStatus ? ['provider_status' => $providerStatus] : []),
            ]);

        return $attempt->fresh();
    }

    private function applyVerified(PaymentAttempt $attempt, array $data, bool $confirmedClosed = false): PaymentAttempt
    {
        return DB::transaction(function () use ($attempt, $data, $confirmedClosed): PaymentAttempt {
            $schedule = EventSchedule::whereKey($attempt->reservation->event_schedule_id)->lockForUpdate()->firstOrFail();
            $reservation = Reservation::whereKey($attempt->reservation_id)->lockForUpdate()->firstOrFail();
            $payment = PaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            $this->assertMatches($payment, $data);
            if ($payment->paid_at) {
                if (in_array($data['transaction_status'] ?? null, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true)) {
                    $payment->forceFill(['provider_status' => $data['transaction_status'], 'verified_at' => now()])->save();
                }
                if ($payment->advance_status !== 'legacy' && ! $payment->effective_paid_at) {
                    $this->recordEffectiveTime($payment, $data);
                    $payment->save();
                }

                return $payment;
            }
            $state = $data['transaction_status'] ?? '';
            $fraud = $data['fraud_status'] ?? null;
            $paid = ($state === 'settlement' && ($fraud === null || $fraud === 'accept'))
                || ($state === 'capture' && ($data['payment_type'] ?? '') === 'credit_card' && $fraud === 'accept');
            if ($payment->closed_at && ! $paid) {
                return $payment;
            }
            $payment->forceFill([
                'verified_at' => now(), 'provider_status' => mb_substr((string) $state, 0, 40),
                'provider_transaction_id' => isset($data['transaction_id']) ? mb_substr((string) $data['transaction_id'], 0, 100) : null,
                'payment_type' => isset($data['payment_type']) ? mb_substr((string) $data['payment_type'], 0, 40) : null,
                'fraud_status' => is_string($fraud) ? mb_substr($fraud, 0, 40) : null, 'problem' => null,
            ]);
            if ($paid) {
                $otherSeats = $schedule->reservations()->whereKeyNot($reservation->id)->held()->lockForUpdate()->get(['quantity'])->sum('quantity');
                $tickets = $reservation->tickets()->lockForUpdate()->get();
                $otherActive = $reservation->payments()->whereKeyNot($payment->id)->whereNull('closed_at')->whereNull('paid_at')->exists();
                $safe = $reservation->effectiveStatus() === 'pending' && ! $reservation->seat_released_at
                    && ! $reservation->paid_at && ! $otherActive && ! $payment->closed_at
                    && $otherSeats + $reservation->quantity <= $schedule->capacity && $tickets->count() === $reservation->quantity;
                $payment->forceFill(['paid_at' => now(), 'status' => $safe ? 'success' : 'review',
                    'problem' => $safe ? null : 'paid_after_release_or_conflict']);
                if ($payment->advance_status !== 'legacy') {
                    $this->recordEffectiveTime($payment, $data);
                    $payment->forceFill(['advance_status' => 'pending', 'revenue_status' => 'waiting_event']);
                }
                if ($safe) {
                    $reservation->forceFill(['status' => 'confirmed', 'paid_at' => now(), 'payment_hold' => false])->save();
                    foreach ($tickets as $ticket) {
                        if (! $ticket->code) {
                            $ticket->forceFill(['code' => 'GS-'.strtoupper(bin2hex(random_bytes(6)))])->save();
                        }
                    }
                    $this->messaging->recordConfirmation($reservation);
                } elseif ($reservation->status !== 'confirmed') {
                    $reservation->forceFill(['status' => 'review', 'paid_at' => now(), 'payment_hold' => $otherActive || $reservation->payment_hold])->save();
                }
            } elseif ($state === 'expire' || ($confirmedClosed && in_array($state, ['cancel', 'deny', 'failure'], true))) {
                $payment->forceFill(['status' => $state === 'expire' ? 'expired' : 'failed', 'closed_at' => now()]);
                $this->releaseClosedReservation($reservation, $payment, $confirmedClosed);
            } else {
                // A denied/cancelled payment method can be retried inside the same Snap session.
                $payment->status = in_array($state, ['deny', 'cancel', 'failure'], true) ? 'failed' : ($state === 'pending' ? 'pending' : 'unknown');
                if (in_array($state, ['deny', 'cancel', 'failure'], true)) {
                    $payment->problem = 'provider_'.$state;
                }
                if ($fraud !== null && $fraud !== 'accept') {
                    $payment->problem = 'fraud_not_accepted';
                }
            }
            $payment->save();

            return $payment;
        }, 3);
    }

    private function releaseClosedReservation(Reservation $reservation, PaymentAttempt $payment, bool $force): void
    {
        $otherActive = $reservation->payments()->whereKeyNot($payment->id)->whereNull('closed_at')->whereNull('paid_at')->exists();
        $otherPaid = $reservation->payments()->whereKeyNot($payment->id)->whereNotNull('paid_at')->exists();
        if ($otherActive || $otherPaid || $reservation->paid_at || $reservation->status === 'confirmed') {
            return;
        }
        $reservation->payment_hold = false;
        if (($force || $reservation->expires_at->lessThanOrEqualTo(now())) && ! $reservation->seat_released_at) {
            $reservation->forceFill(['status' => 'expired', 'seat_released_at' => now()]);
        }
        $reservation->save();
    }

    private function recordEffectiveTime(PaymentAttempt $payment, array $data): void
    {
        $state = $data['transaction_status'] ?? '';
        $fraud = $data['fraud_status'] ?? null;
        if (! (($state === 'settlement' && in_array($fraud, [null, 'accept'], true))
            || ($state === 'capture' && ($data['payment_type'] ?? '') === 'credit_card' && $fraud === 'accept'))) {
            return;
        }
        $field = ($data['transaction_status'] ?? '') === 'settlement' ? 'settlement_time' : 'transaction_time';
        $value = $data[$field] ?? null;
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $value)) {
            return;
        }
        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d H:i:s', $value, 'Asia/Jakarta');
            if (! $date || $date->format('Y-m-d H:i:s') !== $value || $date->isFuture() || $date->year < 1900) {
                return;
            }
            $payment->forceFill(['effective_paid_at' => $date, 'effective_time_source' => $field]);
        } catch (Throwable) {
            // Payment/ticket validity does not depend on the provider's accounting timestamp being usable.
        }
    }
}
