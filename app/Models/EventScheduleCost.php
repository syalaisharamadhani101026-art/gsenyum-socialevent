<?php

namespace App\Models;

use Database\Factories\EventScheduleCostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'amount'])]
class EventScheduleCost extends Model
{
    /** @use HasFactory<EventScheduleCostFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(EventSchedule::class, 'event_schedule_id');
    }

    public function expense(): HasOne
    {
        return $this->hasOne(EventExpense::class);
    }
}
