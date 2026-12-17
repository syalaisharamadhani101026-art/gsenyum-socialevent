<?php

namespace Database\Factories;

use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'T-'.strtoupper(bin2hex(random_bytes(5))), 'name' => 'Beban Acara Testing',
            'group' => Account::DIRECT_EXPENSE, 'is_active' => true,
        ];
    }

    public function bank(): static
    {
        return $this->state(fn (): array => ['name' => 'Bank Testing', 'group' => Account::CASH_BANK]);
    }
}
