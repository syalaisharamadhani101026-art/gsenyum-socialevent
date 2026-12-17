<?php

namespace Database\Factories;

use App\Models\PaymentAttempt;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentAttempt>
 */
class PaymentAttemptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reservation_id' => Reservation::factory(), 'order_id' => 'GSH-'.strtoupper(bin2hex(random_bytes(16))),
            'amount' => 350000, 'currency' => 'IDR', 'status' => 'pending',
            'environment' => 'sandbox', 'advance_status' => 'waiting_payment', 'revenue_status' => 'waiting_payment',
            'creation_started_at' => now(), 'creation_claimed_at' => now(), 'page_expires_at' => now()->addMinutes(29),
        ];
    }

    public function operationalVerified(): static
    {
        return $this->state(fn (): array => ['environment' => 'production', 'status' => 'success',
            'verified_at' => now(), 'paid_at' => now(), 'effective_paid_at' => now(), 'effective_time_source' => 'settlement_time',
            'provider_status' => 'settlement', 'provider_transaction_id' => 'verified-fixture-'.fake()->uuid(), 'payment_type' => 'bank_transfer',
            'advance_status' => 'pending', 'revenue_status' => 'waiting_event']);
    }
}
