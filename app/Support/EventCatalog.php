<?php

namespace App\Support;

use App\Models\EventSchedule;

class EventCatalog
{
    /** @return array<string, mixed> */
    public static function present(EventSchedule $schedule): array
    {
        return [
            'slug' => $schedule->slug, 'title' => $schedule->title, 'category' => $schedule->category,
            'description' => $schedule->description, 'image' => $schedule->image,
            'image_alt' => 'Foto ilustrasi acara '.$schedule->title,
            'date' => $schedule->date->format('Y-m-d'),
            'time' => str_replace(':', '.', substr($schedule->start_time, 0, 5)).' – '.str_replace(':', '.', substr($schedule->end_time, 0, 5)).' WIB',
            'location' => $schedule->location, 'price' => $schedule->price,
            'capacity' => $schedule->capacity,
            'available' => $schedule->publicAvailableSeats(),
            'status' => $schedule->status, 'status_label' => $schedule->statusLabel(),
        ];
    }
}
