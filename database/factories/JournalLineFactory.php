<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JournalLine>
 */
class JournalLineFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'journal_entry_id' => JournalEntry::factory(), 'position' => 1, 'account_id' => Account::factory(),
            'account_code' => '5-101', 'account_name' => 'Beban Testing', 'account_group' => Account::DIRECT_EXPENSE,
            'debit' => 850000, 'credit' => 0,
        ];
    }
}
