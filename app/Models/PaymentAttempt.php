<?php

namespace App\Models;

use Database\Factories\PaymentAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Hidden(['snap_token', 'redirect_url'])]
class PaymentAttempt extends Model
{
    /** @use HasFactory<PaymentAttemptFactory> */
    use HasFactory;

    public const LIST_STATUSES = ['success' => 'Berhasil', 'uncertain' => 'Belum Pasti', 'failed' => 'Gagal'];

    private const REFUND_STATES = ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'];

    public function listingStatus(): string
    {
        if ($this->paid_at || $this->status === 'success' || in_array($this->provider_status, self::REFUND_STATES, true)) {
            return 'success';
        }

        return $this->closed_at && in_array($this->status, ['failed', 'expired'], true) ? 'failed' : 'uncertain';
    }

    #[Scope]
    protected function forListingStatus(Builder $query, string $status): void
    {
        if ($status === 'success') {
            $query->where(fn (Builder $query) => $query->whereNotNull('paid_at')->orWhere('status', 'success')->orWhereIn('provider_status', self::REFUND_STATES));

            return;
        }
        $query->whereNull('paid_at')->where('status', '!=', 'success')
            ->where(fn (Builder $query) => $query->whereNull('provider_status')->orWhereNotIn('provider_status', self::REFUND_STATES));
        if ($status === 'failed') {
            $query->whereNotNull('closed_at')->whereIn('status', ['failed', 'expired']);
        } else {
            $query->where(fn (Builder $query) => $query->whereNull('closed_at')->orWhereNotIn('status', ['failed', 'expired']));
        }
    }

    public function canAdminCancel(): bool
    {
        return $this->environment === 'sandbox' && $this->listingStatus() !== 'success' && ! $this->closed_at
            && ! $this->reservation->paid_at && $this->reservation->status !== 'confirmed'
            && ($this->page_expires_at->lessThanOrEqualTo(now()) || $this->reservation->schedule->endsAt()->lessThanOrEqualTo(now('Asia/Jakarta')));
    }

    protected function casts(): array
    {
        return [
            'amount' => 'integer', 'snap_token' => 'encrypted', 'redirect_url' => 'encrypted',
            'page_expires_at' => 'immutable_datetime', 'creation_started_at' => 'immutable_datetime',
            'creation_claimed_at' => 'immutable_datetime',
            'verified_at' => 'immutable_datetime', 'paid_at' => 'immutable_datetime', 'closed_at' => 'immutable_datetime',
            'effective_paid_at' => 'immutable_datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function journals(): HasMany
    {
        return $this->hasMany(JournalEntry::class)->orderBy('id');
    }

    public function accountingLabel(string $stage): string
    {
        return match ($this->{$stage.'_status'}) {
            'posted' => 'Diposting', 'excluded' => 'Sandbox — di luar pembukuan operasional',
            'legacy' => 'Transaksi lama — tanpa backfill otomatis', 'failed' => 'Gagal posting — dapat diproses ulang',
            'review' => 'Perlu tinjauan', 'waiting_event' => 'Menunggu konfirmasi acara',
            'pending' => 'Menunggu posting', default => 'Menunggu pembayaran terverifikasi',
        };
    }

    public function accountingProblemLabel(string $stage): ?string
    {
        return match ($this->{$stage.'_problem'}) {
            'mapping' => 'Pemetaan COA belum siap atau akun tidak aktif. Periksa Pemetaan Jurnal.',
            'payment' => 'Pembayaran/reservasi belum memenuhi syarat. Tinjau verifikasi dan konflik pembayaran.',
            'payment_date' => 'Waktu pembayaran efektif dari provider tidak tersedia atau tidak valid.',
            'not_advance' => 'Pembayaran tidak terjadi sebelum waktu acara. Memerlukan tinjauan Accounting.',
            'source' => 'Jurnal uang muka valid belum tersedia atau sumber berbeda. Periksa transaksi asal.',
            'posting_failed' => 'Penyimpanan jurnal gagal. Pembayaran dan tiket tetap sah; proses ulang setelah kendala diperbaiki.',
            default => null,
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'success' => 'Berhasil', 'failed' => 'Gagal', 'expired' => 'Kedaluwarsa',
            'review' => 'Perlu Tinjauan Admin', 'unknown', 'creating' => 'Status Belum Pasti',
            default => 'Menunggu Pembayaran',
        };
    }

    public function problemLabel(): ?string
    {
        return match ($this->problem) {
            'not_found' => 'Status belum tersedia di Midtrans; sesi Snap mungkin masih aktif.',
            'create_unconfirmed' => 'Respons pembuatan pembayaran belum dapat dipastikan.',
            'verification_unconfirmed' => 'Verifikasi pembayaran belum dapat dipastikan.',
            'fraud_not_accepted' => 'Hasil pemeriksaan fraud belum diterima.',
            'paid_after_release_or_conflict' => 'Pembayaran diterima setelah kursi dilepas atau terjadi konflik pesanan.',
            'cancellation_unconfirmed' => 'Penutupan pembayaran belum dikonfirmasi Midtrans. Kursi tetap ditahan; periksa kembali.',
            'snap_cancelled' => 'Midtrans mengonfirmasi sesi Snap dibatalkan tanpa transaksi pembayaran aktif.',
            'provider_deny' => 'Metode pembayaran ditolak provider. Sesi Snap belum dipastikan berakhir.',
            'provider_cancel' => 'Metode pembayaran dibatalkan provider. Sesi Snap belum dipastikan berakhir.',
            'provider_failure' => 'Provider melaporkan kegagalan metode pembayaran. Sesi Snap belum dipastikan berakhir.',
            null => null,
            default => 'Pembayaran memerlukan pemeriksaan ulang.',
        };
    }
}
