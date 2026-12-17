<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;

class AccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            ['code' => '1-101', 'name' => 'Kas', 'group' => Account::CASH_BANK],
            ['code' => '1-102', 'name' => 'Bank', 'group' => Account::CASH_BANK],
            ['code' => '5-101', 'name' => 'Konsumsi Acara', 'group' => Account::DIRECT_EXPENSE],
            ['code' => '5-102', 'name' => 'Perlengkapan Acara', 'group' => Account::DIRECT_EXPENSE],
            ['code' => '6-101', 'name' => 'Promosi Acara', 'group' => Account::OPERATING_EXPENSE],
        ] as $account) {
            Account::firstOrCreate(['code' => $account['code']], [...$account, 'is_active' => true]);
        }
    }
}
