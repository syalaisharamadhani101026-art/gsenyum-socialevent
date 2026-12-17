<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Hidden(['token_hash', 'email_hash'])]
class ReservationRecovery extends Model
{
    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime', 'prepared_at' => 'immutable_datetime',
            'consumed_at' => 'immutable_datetime', 'sent_at' => 'immutable_datetime'];
    }

    public function reservations(): BelongsToMany
    {
        return $this->belongsToMany(Reservation::class, 'recovery_reservations', 'recovery_id', 'reservation_id');
    }
}
