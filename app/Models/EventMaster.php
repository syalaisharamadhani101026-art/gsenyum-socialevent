<?php

namespace App\Models;

use Database\Factories\EventMasterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'event_category_id', 'category', 'description', 'image'])]
class EventMaster extends Model
{
    /** @use HasFactory<EventMasterFactory> */
    use HasFactory;

    public const IMAGES = [
        'images/events/cinematic-pilates-ribbon.jpg' => 'Poster Cinematic Pilates Ribbon',
        'images/events/cinematic-yoga.jpg' => 'Poster Cinematic Yoga Coach Martha',
        'images/events/breakfast-hari-pahlawan.jpg' => 'Poster Breakfast Experience Hari Pahlawan',
        'images/events/poolside.jpg' => 'Area Kolam Renang (Poolside)',
        'images/events/diamond-room.jpg' => 'Diamond Meeting Room',
        'images/events/ruby-room.jpg' => 'Ruby Meeting Room',
        'images/events/table-manner.jpg' => 'Table Manners Room',
        'images/events/restaurant.jpg' => 'Forest Restaurant & Buffet',
        'images/events/bistro-cafe.jpg' => 'Bistro Cafe (Tempat Kencan)',
        'images/events/intimate-wedding.jpg' => 'Intimate Celebration & Wedding',
        'images/events/hotel-facade.jpg' => 'Gedung Depan Hotel',
        'images/events/ballroom.jpg' => 'Ballroom Grand Senyum',
        'images/events/gala.jpg' => 'Gala Dinner & Perjamuan',
        'images/events/workshop.jpg' => 'Lokakarya / Workshop',
        'images/events/dining.jpg' => 'Dining & Kuliner',
    ];

    public function costs(): HasMany
    {
        return $this->hasMany(EventMasterCost::class)->orderBy('id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(EventSchedule::class);
    }

    public function eventCategory(): BelongsTo
    {
        return $this->belongsTo(EventCategory::class);
    }

    public function categoryName(): string
    {
        return $this->eventCategory?->name ?? $this->category ?? '';
    }
}
