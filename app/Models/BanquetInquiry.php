<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'package_type', 'package_name', 'venue_name', 'event_date',
    'pax', 'estimated_cost', 'contact_name', 'contact_email', 'contact_whatsapp',
    'notes', 'status', 'banquet_package_id', 'package_rate', 'package_min_pax', 'package_highlights', 'form_token',
])]
class BanquetInquiry extends Model
{
    use HasFactory;

    public const STATUS_NEW = 'new';

    public const STATUS_CONTACTED = 'contacted';

    public const STATUS_OFFER = 'offer';

    public const STATUS_DEAL = 'deal';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    protected function casts(): array
    {
        return [
            'event_date' => 'immutable_date',
            'pax' => 'integer',
            'estimated_cost' => 'integer',
            'package_rate' => 'integer',
            'package_min_pax' => 'integer',
            'package_highlights' => 'array',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(BanquetPackage::class, 'banquet_package_id');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(BanquetInquiryAction::class)->orderBy('id');
    }

    public static function transitions(): array
    {
        return [
            self::STATUS_NEW => [self::STATUS_CONTACTED, self::STATUS_CANCELLED],
            self::STATUS_CONTACTED => [self::STATUS_OFFER, self::STATUS_CANCELLED],
            self::STATUS_OFFER => [self::STATUS_DEAL, self::STATUS_REJECTED, self::STATUS_CANCELLED],
            self::STATUS_DEAL => [], self::STATUS_REJECTED => [], self::STATUS_CANCELLED => [],
        ];
    }

    public function statusLabel(): string
    {
        return self::statusName($this->status);
    }

    public static function statusName(string $status): string
    {
        return match ($status) {
            self::STATUS_NEW => 'Baru',
            self::STATUS_CONTACTED => 'Diproses',
            self::STATUS_OFFER => 'Penawaran',
            self::STATUS_DEAL => 'Deal',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => ucfirst($status),
        };
    }
}
