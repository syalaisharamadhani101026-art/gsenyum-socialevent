<?php

namespace App\Models;

use Database\Factories\EventExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['description', 'paid_on', 'amount', 'expense_account_id', 'funding_account_id'])]
class EventExpense extends Model
{
    /** @use HasFactory<EventExpenseFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['amount' => 'integer', 'estimate_amount' => 'integer', 'event_schedule_id' => 'integer', 'event_schedule_cost_id' => 'integer', 'paid_on' => 'immutable_date', 'posted_at' => 'immutable_datetime'];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(EventSchedule::class, 'event_schedule_id');
    }

    public function estimate(): BelongsTo
    {
        return $this->belongsTo(EventScheduleCost::class, 'event_schedule_cost_id');
    }

    public function expenseAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'expense_account_id');
    }

    public function fundingAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'funding_account_id');
    }

    public function journal(): HasOne
    {
        return $this->hasOne(JournalEntry::class);
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function statusLabel(): string
    {
        return $this->status === 'posted' ? 'Diposting' : 'Draf';
    }
}
