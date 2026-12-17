<?php

namespace Database\Factories;

use App\Models\EventExpense;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JournalEntry>
 */
class JournalEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => 'JB-TEST-'.strtoupper(bin2hex(random_bytes(8))), 'event_expense_id' => EventExpense::factory(),
            'event_schedule_id' => fn (array $attributes): int => EventExpense::findOrFail($attributes['event_expense_id'])->event_schedule_id,
            'entry_date' => now()->format('Y-m-d'), 'description' => 'Jurnal testing', 'posted_by' => User::factory()->admin(),
        ];
    }
}
