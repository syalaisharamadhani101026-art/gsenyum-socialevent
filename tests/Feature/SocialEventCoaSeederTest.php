<?php

namespace Tests\Feature;

use App\Models\Account;
use Database\Seeders\AccountSeeder;
use Database\Seeders\SocialEventCoaSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SocialEventCoaSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_two_runs_preserve_existing_inactive_account_and_code_collision_without_duplicate_functions(): void
    {
        $cash = Account::factory()->bank()->create(['code' => '1-101', 'name' => 'Kas', 'is_active' => false]);
        $collision = Account::factory()->create(['code' => '5001', 'name' => 'Biaya lama khusus', 'group' => Account::OPERATING_EXPENSE]);
        $originalCash = $cash->fresh()->getRawOriginal();
        $originalCollision = $collision->fresh()->getRawOriginal();

        $this->seed(SocialEventCoaSeeder::class);
        $firstRun = Account::orderBy('id')->get()->map->getRawOriginal()->all();
        $this->seed(SocialEventCoaSeeder::class);

        $this->assertSame($firstRun, Account::orderBy('id')->get()->map->getRawOriginal()->all());
        $this->assertSame($originalCash, $cash->fresh()->getRawOriginal());
        $this->assertSame($originalCollision, $collision->fresh()->getRawOriginal());
        $this->assertDatabaseCount('accounts', 12);
        $this->assertSame(1, Account::where('name', 'Kas')->count());
        $this->assertDatabaseHas('accounts', ['code' => '5002', 'name' => 'Beban Honor Trainer', 'group' => Account::DIRECT_EXPENSE]);
        $this->assertDatabaseHas('accounts', ['code' => '5007', 'name' => 'Beban Administrasi Acara', 'group' => Account::OPERATING_EXPENSE]);
        $this->assertDatabaseCount('journal_entries', 0);
        $this->assertDatabaseCount('journal_lines', 0);
        $this->assertDatabaseCount('payment_attempts', 0);
        $this->assertDatabaseCount('reservations', 0);
        $this->assertDatabaseCount('event_expenses', 0);
        $this->assertDatabaseCount('social_event_account_mappings', 0);
    }

    public function test_five_phase_5a_accounts_are_preserved_and_matching_functions_reused(): void
    {
        $this->seed(AccountSeeder::class);
        $oldAccounts = Account::orderBy('id')->get()->map->getRawOriginal()->all();

        $this->seed(SocialEventCoaSeeder::class);
        $this->seed(SocialEventCoaSeeder::class);

        $this->assertSame($oldAccounts, Account::orderBy('id')->limit(5)->get()->map->getRawOriginal()->all());
        $this->assertDatabaseCount('accounts', 12);
        $this->assertSame(['1003', '2001', '4001', '5001', '5002', '5003', '5006'], Account::whereNotIn('id', array_column($oldAccounts, 'id'))->orderBy('code')->pluck('code')->all());
        foreach (['Kas', 'Bank', 'Konsumsi Acara', 'Promosi Acara', 'Perlengkapan Acara'] as $name) {
            $this->assertSame(1, Account::where('name', $name)->count());
        }
    }

    public function test_asset_code_collision_uses_free_asset_code_without_reclassifying_existing_bank(): void
    {
        $old = Account::factory()->bank()->create(['code' => '1003', 'name' => 'Bank Cadangan']);
        $original = $old->fresh()->getRawOriginal();

        $this->seed(SocialEventCoaSeeder::class);
        $this->seed(SocialEventCoaSeeder::class);

        $this->assertSame($original, $old->fresh()->getRawOriginal());
        $this->assertDatabaseHas('accounts', ['code' => '1004', 'name' => 'Dana dalam Penyelesaian Midtrans', 'group' => Account::MIDTRANS_CLEARING]);
        $this->assertSame(1, Account::where('group', Account::MIDTRANS_CLEARING)->count());
    }
}
