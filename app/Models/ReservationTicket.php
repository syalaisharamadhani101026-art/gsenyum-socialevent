<?php

namespace App\Models;

use Database\Factories\ReservationTicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['position', 'holder_name', 'checked_in_at', 'checked_in_by', 'checkin_notes'])]
class ReservationTicket extends Model
{
    /** @use HasFactory<ReservationTicketFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'immutable_datetime',
        ];
    }

    public function isCheckedIn(): bool
    {
        return $this->checked_in_at !== null;
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }
}
