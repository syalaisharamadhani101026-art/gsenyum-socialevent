<?php

namespace App\Models;

use Database\Factories\SocialEventAccountMappingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialEventAccountMapping extends Model
{
    /** @use HasFactory<SocialEventAccountMappingFactory> */
    use HasFactory;

    public function receiptAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'receipt_account_id');
    }

    public function advanceAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'advance_account_id');
    }

    public function revenueAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'revenue_account_id');
    }
}
