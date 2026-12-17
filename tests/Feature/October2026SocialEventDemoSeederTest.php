<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\EventExpense;
use App\Models\EventMaster;
use App\Models\EventSchedule;
use App\Models\JournalEntry;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Models\SocialEventAccountMapping;
use App\Models\User;
use App\Support\AccountingReports;
use App\Support\RevenuePosting;
use Carbon\CarbonImmutable;
use Database\Seeders\October2026SocialEventDemoSeeder;
use Database\Seeders\SocialEventCoaSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Grammars\MySqlGrammar;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Fluent;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use RuntimeException;
use Tests\TestCase;

class October2026SocialEventDemoSeederTest extends TestCase
{
    public function test_seeder_refuses_non_demo_database_before_writing(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('hanya MySQL lokal senyumin_defense_demo');

        app(October2026SocialEventDemoSeeder::class)->run();
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_mysql_demo_is_repeatable_reconciles_reports_and_preserves_conflicting_posted_data(): void
    {
        if (getenv('RUN_MYSQL_CONCURRENCY') !== '1') {
            $this->markTestSkipped('Opt-in memakai tabel prefix acak pada senyumin_defense_demo, bukan tabel demo yang dipakai pengguna.');
        }
        Http::preventStrayRequests();
        $connection = config('database.connections.mysql');
        $connection['url'] = null;
        $connection['database'] = 'senyumin_defense_demo';
        $connection['prefix'] = 'oct7b_'.bin2hex(random_bytes(3)).'_';
        config(['database.connections.october_demo_testing' => $connection, 'database.default' => 'october_demo_testing']);
        DB::setDefaultConnection('october_demo_testing');
        $db = DB::connection();
        $this->assertSame('senyumin_defense_demo', $db->selectOne('SELECT DATABASE() AS name', [], false)->name);
        $db->setSchemaGrammar(new class($db) extends MySqlGrammar
        {
            public function compileForeign(Blueprint $blueprint, Fluent $command): string
            {
                if (str_starts_with($command->index, 'se_mapping_')) {
                    $command->index = $this->connection->getTablePrefix().$command->index;
                }

                return parent::compileForeign($blueprint, $command);
            }
        });
        try {
            $this->assertSame(0, Artisan::call('migrate', ['--database' => 'october_demo_testing', '--force' => true, '--no-interaction' => true]));
            $this->travelTo(CarbonImmutable::parse('2026-11-07 18:00:00', 'Asia/Jakarta'));
            $admin = User::factory()->admin()->create(['email' => 'admin.sidang@example.test']);
            $this->seed(SocialEventCoaSeeder::class);
            $mapping = new SocialEventAccountMapping;
            $mapping->forceFill(['id' => 1, 'receipt_account_id' => Account::where('group', Account::MIDTRANS_CLEARING)->sole()->id,
                'advance_account_id' => Account::where('group', Account::CUSTOMER_ADVANCE)->sole()->id,
                'revenue_account_id' => Account::where('group', Account::EVENT_REVENUE)->sole()->id, 'updated_by' => $admin->id])->save();
            $november = EventSchedule::factory()->closed()->create(['slug' => 'unrelated-november-fixture']);
            $beforeNovember = $november->fresh()->getRawOriginal();
            Account::factory()->create(['code' => '3001', 'name' => 'Akun lama, jangan diambil alih']);

            $this->seed(October2026SocialEventDemoSeeder::class);
            $snapshot = $this->snapshot();
            $this->seed(October2026SocialEventDemoSeeder::class);

            $this->assertSame($snapshot, $this->snapshot());
            $this->assertSame($beforeNovember, $november->fresh()->getRawOriginal());
            $this->assertDatabaseHas('accounts', ['code' => '3002', 'group' => Account::DEMO_EQUITY]);
            $this->assertSame(4, EventMaster::where('description', 'like', 'OCT2026-FIXTURE%')->count());
            $schedules = EventSchedule::where('slug', 'like', 'demo-oktober-2026-%')->orderBy('date')->get();
            $this->assertCount(8, $schedules);
            $this->assertSame([20, 18, 16, 20, 22, 20, 18, 16], $schedules->map(fn ($schedule): int => (int) $schedule->reservations()->sum('quantity'))->all());
            $this->assertSame([10, 12, 14, 10, 8, 10, 12, 14], $schedules->map->availableSeats()->all());
            $this->assertSame($schedules[0]->event_master_id, $schedules[4]->event_master_id);
            $this->assertSame(1900000, (int) $schedules[0]->costs()->limit(3)->get()->sum('amount'));
            $this->assertSame(2000000, (int) $schedules[4]->costs()->limit(3)->get()->sum('amount'));
            $this->assertSame(1900000, (int) $schedules[0]->master->costs()->limit(3)->get()->sum('amount'));
            $this->assertDatabaseCount('reservations', 64);
            $this->assertDatabaseCount('payment_attempts', 64);
            $this->assertDatabaseCount('reservation_tickets', 150);
            $this->assertSame(150, ReservationTicket::distinct()->count('holder_name'));
            $this->assertSame(150, ReservationTicket::distinct()->count('code'));
            $this->assertSame(150, (int) Reservation::held()->sum('quantity'));
            $this->assertDatabaseCount('event_expenses', 40);
            $this->assertDatabaseCount('journal_entries', 169);
            foreach (JournalEntry::with('lines')->get() as $journal) {
                $this->assertSame((int) $journal->lines->sum('debit'), (int) $journal->lines->sum('credit'));
            }
            $reports = app(AccountingReports::class);
            $filters = ['from' => '2026-10-01', 'to' => '2026-10-31'];
            $this->assertSame(['revenue' => 28700000, 'direct' => 16800000, 'operating' => 2020000, 'unmapped' => 0,
                'gross_profit' => 11900000, 'operating_profit' => 9880000], $reports->profitLoss($filters)['totals']);
            $this->assertSame(['recognized' => 28700000, 'count' => 64], $reports->revenue($filters)['totals']);
            $this->assertSame(['actual' => 18820000, 'estimate' => 20020000, 'count' => 40], $reports->expenses($filters)['totals']);
            $this->assertSame(['debit' => 73220000, 'credit' => 73220000], $reports->journal($filters)['totals']);
            $advance = Account::where('group', Account::CUSTOMER_ADVANCE)->sole();
            $ledger = $reports->ledger([...$filters, 'account_id' => $advance->id]);
            $this->assertSame(-3000000, $ledger['opening']);
            $this->assertSame(0, $ledger['closing']);
            $bank = Account::where('name', 'Bank')->sole();
            $ledger = $reports->ledger([...$filters, 'account_id' => $bank->id]);
            $this->assertSame(25000000, $ledger['opening']);
            $this->assertSame(6180000, $ledger['closing']);
            $this->assertSame(0, $reports->revenue(['to' => '2026-09-30'])['totals']['recognized']);
            $this->actingAs($admin);
            foreach (['admin.reports.journal', 'admin.reports.ledger', 'admin.reports.expenses', 'admin.reports.revenue', 'admin.reports.profit-loss'] as $route) {
                $this->get(route($route, [...$filters, 'account_id' => $bank->id]))->assertOk();
            }
            $opening = JournalEntry::where('kind', 'demo_opening')->sole();
            $this->get(route('admin.journals.show', $opening))->assertOk()->assertSee('Fixture saldo awal Bank demo');
            $this->get(route('admin.reports.journal', ['from' => '2026-09-29', 'to' => '2026-09-29']))->assertOk()->assertSee('OCT2026-OPENING-BANK');
            foreach (['admin.masters.edit' => EventMaster::where('description', 'like', 'OCT2026-FIXTURE%')->firstOrFail(),
                'admin.schedules.show' => $schedules[0], 'admin.reservations.show' => Reservation::firstOrFail(),
                'admin.expenses.show' => EventExpense::firstOrFail(), 'admin.journals.show' => JournalEntry::where('kind', 'revenue')->firstOrFail()] as $route => $record) {
                $this->get(route($route, $record))->assertOk();
            }
            $sandboxReservation = Reservation::factory()->for($november, 'schedule')->create(['status' => 'confirmed', 'paid_at' => now()]);
            $sandboxPayment = PaymentAttempt::factory()->for($sandboxReservation)->operationalVerified()->create(['environment' => 'sandbox']);
            app(RevenuePosting::class)->process($sandboxPayment);
            $this->assertSame('excluded', $sandboxPayment->fresh()->advance_status);
            $this->assertSame(0, $sandboxPayment->journals()->count());

            $expense = EventExpense::firstOrFail();
            $expense->forceFill(['description' => 'Diubah pengguna; jangan ditimpa'])->save();
            $beforeConflict = $this->snapshot();
            try {
                app(October2026SocialEventDemoSeeder::class)->run();
                $this->fail('Seeder harus menolak data sumber yang sudah diubah pengguna.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('Konflik sumber demo', $exception->getMessage());
            }
            $this->assertSame($beforeConflict, $this->snapshot());
            $db->statement('USE information_schema');
            try {
                app(October2026SocialEventDemoSeeder::class)->run();
                $this->fail('Nama koneksi yang benar tidak boleh mengabaikan database aktual yang berbeda.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('Database aktual bukan senyumin_defense_demo', $exception->getMessage());
            } finally {
                $db->statement('USE senyumin_defense_demo');
            }
            $this->assertSame($beforeConflict, $this->snapshot());
            Http::assertNothingSent();
        } finally {
            if ($db->selectOne('SELECT DATABASE() AS name', [], false)->name === 'senyumin_defense_demo'
                && preg_match('/^oct7b_[a-f0-9]{6}_$/D', $db->getTablePrefix())) {
                foreach (['recovery_reservations', 'reservation_recoveries', 'reservation_emails', 'journal_lines', 'journal_entries', 'social_event_account_mappings', 'event_expenses', 'accounts', 'payment_attempts',
                    'reservation_tickets', 'reservations', 'event_schedule_costs', 'event_schedules', 'event_master_costs', 'event_masters',
                    'sessions', 'password_reset_tokens', 'users', 'job_batches', 'failed_jobs', 'jobs', 'cache_locks', 'cache', 'migrations'] as $table) {
                    Schema::connection('october_demo_testing')->dropIfExists($table);
                }
            }
            DB::disconnect('october_demo_testing');
        }
    }

    /** @return array<string, array> */
    private function snapshot(): array
    {
        $rows = [];
        foreach (['accounts', 'event_masters', 'event_master_costs', 'event_schedules', 'event_schedule_costs', 'reservations',
            'reservation_tickets', 'payment_attempts', 'event_expenses', 'journal_entries', 'journal_lines'] as $table) {
            $rows[$table] = DB::table($table)->orderBy('id')->get()->map(fn (object $row): array => (array) $row)->all();
        }

        return $rows;
    }
}
