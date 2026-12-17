<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\EventSchedule;
use App\Models\JournalEntry;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Models\SocialEventAccountMapping;
use App\Models\User;
use App\Support\AccountingReports;
use App\Support\EventCompletion;
use App\Support\ExpensePosting;
use App\Support\RevenuePosting;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;
use Throwable;

class MySqlRevenueReportsTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_mysql_revenue_and_multi_step_totals_handle_pages_ticket_counts_signed_amounts_and_unmapped_groups(): void
    {
        if (getenv('RUN_MYSQL_CONCURRENCY') !== '1') {
            $this->markTestSkipped('Opt-in RUN_MYSQL_CONCURRENCY=1 memakai senyumin_revenue_testing dengan prefix khusus laporan.');
        }
        $connection = config('database.connections.mysql');
        $connection['url'] = null;
        $connection['database'] = 'information_schema';
        $connection['prefix'] = '';
        config(['database.connections.revenue_report_test_server' => $connection]);
        try {
            DB::connection('revenue_report_test_server')->statement('CREATE DATABASE IF NOT EXISTS `senyumin_revenue_testing` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (Throwable $exception) {
            $this->markTestSkipped('MySQL testing tidak tersedia ('.get_class($exception).').');
        }
        $connection['database'] = 'senyumin_revenue_testing';
        $connection['prefix'] = 'r6b_'.bin2hex(random_bytes(3)).'_';
        config(['database.connections.revenue_report_mysql_testing' => $connection, 'database.default' => 'revenue_report_mysql_testing']);
        DB::setDefaultConnection('revenue_report_mysql_testing');
        $db = DB::connection();
        $this->assertSame('senyumin_revenue_testing', $db->getDatabaseName());
        try {
            $this->assertSame(0, Artisan::call('migrate', ['--database' => 'revenue_report_mysql_testing', '--force' => true, '--no-interaction' => true]));
            $this->travelTo(CarbonImmutable::parse('2026-12-06 10:00:00', 'Asia/Jakarta'));
            $admin = User::factory()->admin()->create();
            SocialEventAccountMapping::factory()->create(['updated_by' => $admin->id]);
            $schedule = EventSchedule::factory()->published()->create(['date' => '2026-12-05']);
            $paidAt = CarbonImmutable::parse('2026-11-28 09:00:00', 'Asia/Jakarta');
            $posting = app(RevenuePosting::class);
            for ($index = 0; $index < 16; $index++) {
                $reservation = Reservation::factory()->for($schedule, 'schedule')->create(['quantity' => 4, 'unit_price' => 25000, 'total' => 100000, 'status' => 'confirmed', 'paid_at' => $paidAt]);
                ReservationTicket::factory()->for($reservation)->count(4)->sequence(fn ($sequence): array => ['position' => $sequence->index + 1])->create();
                $payment = PaymentAttempt::factory()->for($reservation)->operationalVerified()->create(['amount' => 100000, 'effective_paid_at' => $paidAt]);
                $posting->process($payment);
            }
            $reports = app(AccountingReports::class);
            $this->assertSame(['recognized' => 0, 'count' => 0], $reports->revenue([])['totals']);
            app(EventCompletion::class)->confirm($schedule, '2026-12-05', $admin->id);
            $direct = Account::factory()->create(['code' => '5-101', 'name' => 'Konsumsi Acara']);
            $operating = Account::factory()->create(['code' => '6-101', 'name' => 'Promosi Acara', 'group' => Account::OPERATING_EXPENSE]);
            $bank = Account::factory()->bank()->create(['code' => '1002']);
            $expenses = app(ExpensePosting::class);
            foreach ([[$direct, 600000], [$operating, 100000]] as [$account, $amount]) {
                $draft = $expenses->saveDraft(['event_schedule_id' => $schedule->id, 'description' => 'MySQL multi-step report test', 'paid_on' => '2026-12-05',
                    'amount' => $amount, 'expense_account_id' => $account->id, 'funding_account_id' => $bank->id], $admin->id);
                $expenses->post($draft, $admin->id);
            }
            $filters = ['schedule_id' => $schedule->id, 'from' => '2026-12-01', 'to' => '2026-12-31'];
            Paginator::currentPageResolver(fn (): int => 2);
            $revenue = $reports->revenue($filters);
            $this->assertSame(['recognized' => 1600000, 'count' => 16], $revenue['totals']);
            $this->assertSame(1, $revenue['revenues']->count());
            $this->assertSame(100000, $revenue['revenues']->first()->recognized_amount);
            $profit = $reports->profitLoss($filters);
            $this->assertSame(['revenue' => 1600000, 'direct' => 600000, 'operating' => 100000, 'unmapped' => 0, 'gross_profit' => 1000000, 'operating_profit' => 900000], $profit['totals']);
            $this->assertSame(0, $reports->revenue(['to' => '2026-11-30'])['totals']['recognized']);
            $other = EventSchedule::factory()->published()->create();
            $this->assertSame(0, $reports->revenue(['schedule_id' => $other->id])['totals']['recognized']);
            $lastPayment = $payment;
            $lastPayment->forceFill(['environment' => 'sandbox'])->save();
            $this->assertSame(1500000, $reports->revenue($filters)['totals']['recognized']);
            $lastPayment->forceFill(['environment' => 'production'])->save();
            $reduction = JournalEntry::where('kind', 'revenue')->firstOrFail();
            foreach ($reduction->lines as $line) {
                $line->forceFill(['debit' => $line->credit, 'credit' => $line->debit])->save();
            }
            $this->assertSame(1400000, $reports->profitLoss($filters)['totals']['revenue']);
            $expenseJournal = JournalEntry::where('kind', 'expense')->whereHas('lines', fn ($query) => $query->where('account_id', $direct->id))->sole();
            $expenseJournal->lines()->where('account_id', $direct->id)->update(['account_group' => 'unmapped_expense']);
            $incomplete = $reports->profitLoss($filters);
            $this->assertFalse($incomplete['complete']);
            $this->assertSame(600000, $incomplete['totals']['unmapped']);
            $this->assertNull($incomplete['totals']['operating_profit']);
        } finally {
            Paginator::currentPageResolver(fn (): int => 1);
            if ($db->getDatabaseName() === 'senyumin_revenue_testing' && preg_match('/^r6b_[a-f0-9]{6}_$/', $db->getTablePrefix())) {
                $schema = Schema::connection('revenue_report_mysql_testing');
                $schema->disableForeignKeyConstraints();
                try {
                    foreach (['ticket_checkin_actions', 'recovery_reservations', 'reservation_recoveries', 'reservation_emails', 'journal_lines', 'journal_entries', 'social_event_account_mappings', 'event_expenses', 'accounts', 'payment_attempts', 'reservation_tickets', 'reservations',
                        'event_schedule_costs', 'event_schedules', 'event_master_costs', 'event_masters', 'event_categories', 'banquet_inquiries', 'sessions', 'password_reset_tokens', 'users',
                        'job_batches', 'failed_jobs', 'jobs', 'cache_locks', 'cache', 'migrations'] as $table) {
                        $schema->dropIfExists($table);
                    }
                } finally {
                    $schema->enableForeignKeyConstraints();
                }
            }
            DB::disconnect('revenue_report_mysql_testing');
            DB::disconnect('revenue_report_test_server');
        }

    }
}
