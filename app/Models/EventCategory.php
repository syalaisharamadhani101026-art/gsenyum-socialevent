<?php

namespace App\Models;

use Database\Factories\EventCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class EventCategory extends Model
{
    /** @use HasFactory<EventCategoryFactory> */
    use HasFactory;

    public static function cleanName(string $name): string
    {
        return trim(preg_replace('/\s+/u', ' ', $name));
    }

    public static function nameKey(string $name): string
    {
        return hash('sha256', mb_strtolower(self::cleanName($name), 'UTF-8'));
    }

    protected function name(): Attribute
    {
        return Attribute::make(set: fn (string $name): array => [
            'name' => self::cleanName($name), 'name_key' => self::nameKey($name),
        ]);
    }

    public function masters(): HasMany
    {
        return $this->hasMany(EventMaster::class);
    }
}
