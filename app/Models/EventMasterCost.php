<?php

namespace App\Models;

use Database\Factories\EventMasterCostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'amount'])]
class EventMasterCost extends Model
{
    /** @use HasFactory<EventMasterCostFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }

    public function master(): BelongsTo
    {
        return $this->belongsTo(EventMaster::class, 'event_master_id');
    }
}
