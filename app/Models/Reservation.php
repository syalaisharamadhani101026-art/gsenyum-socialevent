<?php

namespace App\Models;

use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['buyer_name', 'buyer_email', 'buyer_whatsapp', 'quantity', 'unit_price', 'total', 'expires_at', 'special_requests'])]
#[Hidden(['owner_hash', 'form_token'])]
class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory;

    public const PENDING = 'pending';

    public const EXPIRED = 'expired';

    protected function casts(): array
    {
        return ['event_schedule_id' => 'integer', 'quantity' => 'integer', 'unit_price' => 'integer', 'total' => 'integer', 'expires_at' => 'immutable_datetime', 'payment_hold' => 'boolean', 'paid_at' => 'immutable_datetime', 'seat_released_at' => 'immutable_datetime'];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(EventSchedule::class, 'event_schedule_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(ReservationTicket::class)->orderBy('position');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(PaymentAttempt::class)->latestOfMany();
    }

    public function verifiedTicketPayment(): ?PaymentAttempt
    {
        return $this->payments->first(fn (PaymentAttempt $payment): bool => $payment->status === 'success'
            && $payment->verified_at !== null && $payment->paid_at !== null && $payment->closed_at === null
            && $payment->amount === $this->total && $payment->currency === 'IDR');
    }

    public function hasDownloadableTickets(): bool
    {
        return $this->status === 'confirmed' && $this->paid_at !== null && $this->seat_released_at === null
            && $this->quantity > 0 && $this->tickets->count() === $this->quantity
            && $this->tickets->every(fn (ReservationTicket $ticket): bool => is_string($ticket->code) && trim($ticket->code) !== '')
            && $this->verifiedTicketPayment() !== null;
    }

    #[Scope]
    protected function withIssuedTickets(Builder $query): void
    {
        $query->where('status', 'confirmed')->whereNotNull('paid_at')->whereNull('seat_released_at')
            ->where('quantity', '>', 0)
            ->where('quantity', '=', ReservationTicket::query()->selectRaw('COUNT(*)')
                ->whereColumn('reservation_id', 'reservations.id'))
            ->whereDoesntHave('tickets', fn (Builder $tickets) => $tickets->whereNull('code')->orWhereRaw("TRIM(code) = ''"))
            ->whereHas('payments', fn (Builder $payments) => $payments->where('status', 'success')
                ->whereNotNull('verified_at')->whereNotNull('paid_at')->whereNull('closed_at')
                ->whereColumn('amount', 'reservations.total')->where('currency', 'IDR'));
    }

    #[Scope]
    protected function held(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->where('status', 'confirmed')->orWhere('payment_hold', true)
                ->orWhere(function (Builder $query): void {
                    $query->where('status', self::PENDING)->where('expires_at', '>', now());
                });
        });
    }

    #[Scope]
    protected function expired(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->where('status', self::EXPIRED)->orWhere(function (Builder $query): void {
                $query->where('status', self::PENDING)->where('payment_hold', false)->where('expires_at', '<=', now());
            });
        });
    }

    public function effectiveStatus(): string
    {
        return $this->status === self::PENDING && ! $this->payment_hold && $this->expires_at->lessThanOrEqualTo(now()) ? self::EXPIRED : $this->status;
    }

    public function statusLabel(): string
    {
        return match ($this->effectiveStatus()) {
            self::EXPIRED => 'Kedaluwarsa', 'confirmed' => 'Terkonfirmasi', 'review' => 'Perlu Tinjauan Admin',
            default => 'Menunggu Pembayaran',
        };
    }
}
