<?php

namespace Database\Factories;

use App\Models\EventMaster;
use App\Models\EventSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<EventSchedule> */
class EventScheduleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_master_id' => EventMaster::factory(), 'slug' => 'acara-'.Str::uuid(),
            'title' => 'Perjamuan Budaya Jawa', 'category' => 'Kuliner & Budaya',
            'description' => 'Perjamuan istimewa bersama Grand Senyum.', 'image' => 'images/events/gala.jpg',
            'date' => '2026-11-23', 'start_time' => '18:30', 'end_time' => '21:30',
            'location' => 'Ballroom Senyum', 'price' => 350000, 'capacity' => 80, 'status' => EventSchedule::DRAFT,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['status' => EventSchedule::PUBLISHED]);
    }

    public function closed(): static
    {
        return $this->state(fn (): array => ['status' => EventSchedule::CLOSED]);
    }
}
