<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BanquetInquiryAction extends Model
{
    protected $guarded = [];

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(BanquetInquiry::class, 'banquet_inquiry_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
