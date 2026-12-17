<?php

namespace Database\Factories;

use App\Models\EventSchedule;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Reservation> */
class ReservationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_schedule_id' => EventSchedule::factory()->published(),
            'code' => 'GS-2611-'.strtoupper(bin2hex(random_bytes(8))), 'form_token' => (string) Str::uuid(),
            'owner_hash' => hash('sha256', Str::random(64)), 'buyer_name' => 'Pembeli Testing',
            'buyer_email' => fake()->unique()->safeEmail(), 'buyer_whatsapp' => '081234567890',
            'quantity' => 1, 'unit_price' => 350000, 'total' => 350000, 'status' => 'pending',
            'expires_at' => now()->addMinutes(30),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (): array => ['expires_at' => now()->subMinute()]);
    }
}
