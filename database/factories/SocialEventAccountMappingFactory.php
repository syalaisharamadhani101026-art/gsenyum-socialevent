<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\SocialEventAccountMapping;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocialEventAccountMapping>
 */
class SocialEventAccountMappingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => 1,
            'receipt_account_id' => Account::factory()->state(['code' => '1003', 'name' => 'Dana dalam Penyelesaian Midtrans', 'group' => Account::MIDTRANS_CLEARING]),
            'advance_account_id' => Account::factory()->state(['code' => '2001', 'name' => 'Uang Muka Pelanggan', 'group' => Account::CUSTOMER_ADVANCE]),
            'revenue_account_id' => Account::factory()->state(['code' => '4001', 'name' => 'Pendapatan Tiket Social Event', 'group' => Account::EVENT_REVENUE]),
            'updated_by' => User::factory()->admin(),
        ];
    }
}
