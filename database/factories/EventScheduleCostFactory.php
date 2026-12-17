<?php

namespace Database\Factories;

use App\Models\EventSchedule;
use App\Models\EventScheduleCost;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EventScheduleCost> */
class EventScheduleCostFactory extends Factory
{
    public function definition(): array
    {
        return ['event_schedule_id' => EventSchedule::factory(), 'name' => 'Konsumsi', 'amount' => 1000000];
    }
}
