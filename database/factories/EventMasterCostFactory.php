<?php

namespace Database\Factories;

use App\Models\EventMaster;
use App\Models\EventMasterCost;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EventMasterCost> */
class EventMasterCostFactory extends Factory
{
    public function definition(): array
    {
        return ['event_master_id' => EventMaster::factory(), 'name' => 'Konsumsi', 'amount' => 1000000];
    }
}
