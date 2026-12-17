<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\ReservationTicket;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReservationTicket> */
class ReservationTicketFactory extends Factory
{
    public function definition(): array
    {
        return ['reservation_id' => Reservation::factory(), 'position' => 1, 'holder_name' => fake()->name()];
    }
}
