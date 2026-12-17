<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventFinanceReview extends Model
{
    protected function casts(): array
    {
        return ['event_schedule_id' => 'integer', 'reviewed_by' => 'integer', 'previous_review_id' => 'integer'];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(EventSchedule::class, 'event_schedule_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function previousReview(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_review_id');
    }
}
