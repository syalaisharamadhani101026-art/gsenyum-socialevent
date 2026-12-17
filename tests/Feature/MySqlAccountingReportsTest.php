<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\EventExpense;
use App\Models\EventSchedule;
use App\Models\EventScheduleCost;
use App\Models\User;
use App\Support\AccountingReports;
use App\Support\ExpensePosting;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;
use Throwable;

class MySqlAccountingReportsTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_mysql_reports_reconcile_totals_and_carry_balances_across_dates_and_pages(): void
    {
        if (getenv('RUN_MYSQL_CONCURRENCY') !== '1') {
            $this->markTestSkipped('Opt-in RUN_MYSQL_CONCURRENCY=1 memakai senyumin_expense_testing dengan prefix khusus laporan.');
        }
        $connection = config('database.connections.mysql');
        $connection['url'] = null;
        $connection['database'] = 'information_schema';
        $connection['prefix'] = '';
        config(['database.connections.report_test_server' => $connection]);
        try {
            DB::connection('report_test_server')->statement('CREATE DATABASE IF NOT EXISTS `senyumin_expense_testing` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (Throwable $exception) {
            $this->markTestSkipped('MySQL testing tidak tersedia ('.get_class($exception).').');
        }
        $connection['database'] = 'senyumin_expense_testing';
        $connection['prefix'] = 'e6_'.bin2hex(random_bytes(3)).'_';
        config(['database.connections.report_mysql_testing' => $connection, 'database.default' => 'report_mysql_testing']);
        DB::setDefaultConnection('report_mysql_testing');
        $db = DB::connection();
        $this->assertSame('senyumin_expense_testing', $db->getDatabaseName());
        try {
            $this->assertSame(0, Artisan::call('migrate', ['--database' => 'report_mysql_testing', '--force' => true, '--no-interaction' => true]));
            $this->travelTo(CarbonImmutable::parse('2026-11-07 10:00:00', 'Asia/Jakarta'));
            $admin = User::factory()->admin()->create();
            $schedule = EventSchedule::factory()->create();
            $debit = Account::factory()->create();
            $bank = Account::factory()->bank()->create();
            $cost = EventScheduleCost::factory()->for($schedule, 'schedule')->create(['amount' => 900000]);
            $posting = app(ExpensePosting::class);
            $base = ['event_schedule_id' => $schedule->id, 'description' => 'MySQL report test',
                'expense_account_id' => $debit->id, 'funding_account_id' => $bank->id];
            foreach ([['paid_on' => '2026-10-31', 'amount' => 200000],
                ['paid_on' => '2026-11-01', 'amount' => 850000, 'event_schedule_cost_id' => $cost->id]] as $row) {
                $posting->post($posting->saveDraft([...$base, ...$row], $admin->id), $admin->id);
            }
            for ($index = 0; $index < 15; $index++) {
                $posting->post($posting->saveDraft([...$base, 'paid_on' => $index < 14 ? '2026-11-02' : '2026-11-06', 'amount' => 10000], $admin->id), $admin->id);
            }
            EventExpense::factory()->create(['event_schedule_id' => $schedule->id, 'paid_on' => '2026-11-06', 'amount' => 999999]);
            $debit->update(['is_active' => false]);
            $bank->update(['is_active' => false]);
            $filters = ['schedule_id' => $schedule->id, 'from' => '2026-11-01', 'to' => '2026-11-06'];
            Paginator::currentPageResolver(fn (): int => 2);
            $reports = app(AccountingReports::class);
            $journal = $reports->journal($filters);
            $this->assertSame(['debit' => 1000000, 'credit' => 1000000], $journal['totals']);
            $this->assertSame(16, $journal['journals']->total());
            $this->assertSame(1, $journal['journals']->count());
            $ledger = $reports->ledger([...$filters, 'account_id' => $debit->id]);
            $this->assertSame(200000, $ledger['opening']);
            $this->assertSame(1190000, $ledger['pageOpening']);
            $this->assertSame(1200000, $ledger['closing']);
            $this->assertSame(1200000, $ledger['lines']->first()->running_balance);
            $bankLedger = $reports->ledger([...$filters, 'account_id' => $bank->id]);
            $this->assertSame(-200000, $bankLedger['opening']);
            $this->assertSame(-1190000, $bankLedger['pageOpening']);
            $this->assertSame(-1200000, $bankLedger['closing']);
            Paginator::currentPageResolver(fn (): int => 1);
            $sections = $reports->ledger($filters)['accountSections'];
            $this->assertSame(2, $sections->total());
            $allBank = $sections->firstWhere('id', $bank->id);
            $this->assertSame($bankLedger['opening'], $allBank->opening);
            $this->assertSame($bankLedger['closing'], $allBank->closing);
            $this->assertCount(5, $allBank->journalLines);
            $this->assertSame(-1090000, $allBank->journalLines->last()->running_balance);
            $this->assertFalse($allBank->is_active);
            Paginator::currentPageResolver(fn (): int => 2);
            $expenses = $reports->expenses($filters);
            $this->assertSame(['actual' => 1000000, 'estimate' => 900000, 'count' => 16], $expenses['totals']);
            $this->assertSame(1, $expenses['expenses']->count());
            $this->assertSame(1000000, $expenses['subtotals'][Account::DIRECT_EXPENSE]['actual']);
        } finally {
            Paginator::currentPageResolver(fn (): int => 1);
            if ($db->getDatabaseName() === 'senyumin_expense_testing' && preg_match('/^e6_[a-f0-9]{6}_$/', $db->getTablePrefix())) {
                foreach (['recovery_reservations', 'reservation_recoveries', 'reservation_emails', 'journal_lines', 'journal_entries', 'social_event_account_mappings', 'event_expenses', 'accounts', 'payment_attempts', 'reservation_tickets', 'reservations',
                    'event_schedule_costs', 'event_schedules', 'event_master_costs', 'event_masters', 'sessions', 'password_reset_tokens', 'users',
                    'job_batches', 'failed_jobs', 'jobs', 'cache_locks', 'cache', 'migrations'] as $table) {
                    Schema::connection('report_mysql_testing')->dropIfExists($table);
                }
            }
            DB::disconnect('report_mysql_testing');
            DB::disconnect('report_test_server');
        }
    }
}
