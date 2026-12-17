<?php

namespace Database\Factories;

use App\Models\EventMaster;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EventMaster> */
class EventMasterFactory extends Factory
{
    public function definition(): array
    {
        return ['title' => fake()->sentence(4), 'category' => 'Kuliner & Budaya',
            'description' => fake()->paragraph(), 'image' => 'images/events/gala.jpg'];
    }
}
