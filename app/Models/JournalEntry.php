<?php

namespace App\Models;

use Database\Factories\JournalEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JournalEntry extends Model
{
    /** @use HasFactory<JournalEntryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['entry_date' => 'immutable_date'];
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(EventExpense::class, 'event_expense_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(EventSchedule::class, 'event_schedule_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class)->orderBy('position');
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(PaymentAttempt::class, 'payment_attempt_id');
    }

    public function advanceJournal(): BelongsTo
    {
        return $this->belongsTo(self::class, 'advance_journal_id');
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function kindLabel(): string
    {
        return match ($this->kind) {
            'demo_opening' => 'Saldo Awal — Fixture Demo',
            'advance' => 'Uang Muka Pelanggan', 'revenue' => 'Pengakuan Pendapatan', default => 'Jurnal Beban',
        };
    }
}
