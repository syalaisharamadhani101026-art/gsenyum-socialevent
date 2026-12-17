<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\EventExpense;
use App\Models\EventSchedule;
use App\Models\JournalEntry;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\User;
use App\Support\ExpensePosting;
use App\Support\RevenuePosting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RevenueMigrationTest extends TestCase
{
    public function test_additive_migration_preserves_old_journals_accounts_and_payments_without_backfill(): void
    {
        $migration = 'database/migrations/2026_11_07_084344_add_social_event_revenue_accounting.php';
        $previousMigrations = array_values(array_filter(glob(database_path('migrations/*.php')), fn (string $path): bool => basename($path) !== basename($migration)));
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertSame(0, Artisan::call('migrate', ['--path' => $previousMigrations, '--realpath' => true, '--force' => true, '--no-interaction' => true]));
        $admin = User::factory()->admin()->create();
        $schedule = EventSchedule::factory()->published()->create();
        $expense = EventExpense::factory()->for($schedule, 'schedule')->create(['created_by' => $admin->id]);
        $oldJournal = app(ExpensePosting::class)->post($expense, $admin->id);
        $reservation = Reservation::factory()->for($schedule, 'schedule')->create(['status' => 'confirmed', 'paid_at' => now()]);
        $attributes = PaymentAttempt::factory()->for($reservation)->raw(['status' => 'success', 'paid_at' => now(), 'verified_at' => now()]);
        unset($attributes['environment'], $attributes['advance_status'], $attributes['revenue_status']);
        $paymentId = DB::table('payment_attempts')->insertGetId($attributes);
        $accounts = Account::orderBy('id')->get()->map->getRawOriginal()->all();
        $journal = $oldJournal->fresh()->only(['reference', 'event_expense_id', 'entry_date', 'posted_by']);
        $lines = $oldJournal->lines()->get()->map->getRawOriginal()->all();

        $this->assertSame(0, Artisan::call('migrate', ['--path' => $migration, '--force' => true, '--no-interaction' => true]));

        $payment = PaymentAttempt::findOrFail($paymentId);
        $this->assertSame('unknown', $payment->environment);
        $this->assertSame('legacy', $payment->advance_status);
        $this->assertSame('success', $payment->status);
        app(RevenuePosting::class)->process($payment);
        $this->assertSame($accounts, Account::orderBy('id')->get()->map->getRawOriginal()->all());
        $this->assertSame($journal['reference'], $oldJournal->fresh()->reference);
        $this->assertSame($journal['event_expense_id'], $oldJournal->fresh()->event_expense_id);
        $this->assertSame($journal['posted_by'], $oldJournal->fresh()->posted_by);
        $this->assertSame($lines, $oldJournal->lines()->get()->map->getRawOriginal()->all());
        $this->assertSame('expense', JournalEntry::sole()->kind);
        $this->assertDatabaseCount('journal_entries', 1);
        $this->assertDatabaseCount('social_event_account_mappings', 0);
        $this->assertNull($schedule->fresh()->completed_at);

    }
}
