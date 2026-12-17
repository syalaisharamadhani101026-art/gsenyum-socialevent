<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['slug', 'name', 'category', 'price_per_pax', 'min_pax', 'image', 'description', 'venues', 'highlights', 'is_active'])]
class BanquetPackage extends Model
{
    protected function casts(): array
    {
        return ['price_per_pax' => 'integer', 'min_pax' => 'integer', 'venues' => 'array',
            'highlights' => 'array', 'is_active' => 'boolean'];
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(BanquetInquiry::class);
    }

    #[Scope]
    protected function available(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
