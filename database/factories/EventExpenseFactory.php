<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\EventExpense;
use App\Models\EventSchedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventExpense>
 */
class EventExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => 'BEB-TEST-'.strtoupper(bin2hex(random_bytes(8))), 'event_schedule_id' => EventSchedule::factory(),
            'description' => 'Biaya acara testing', 'paid_on' => now()->format('Y-m-d'), 'amount' => 850000,
            'expense_account_id' => Account::factory(), 'funding_account_id' => Account::factory()->bank(),
            'status' => 'draft', 'created_by' => User::factory()->admin(),
        ];
    }
}
