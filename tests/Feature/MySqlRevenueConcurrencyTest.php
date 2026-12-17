<?php

namespace Tests\Feature;

use App\Models\EventSchedule;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\SocialEventAccountMapping;
use App\Models\User;
use App\Support\RevenuePosting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;
use Throwable;

class MySqlRevenueConcurrencyTest extends TestCase
{
    public static function competingActions(): array
    {
        return ['duplicate advance' => ['advance', ['post', 'post']],
            'duplicate recognition' => ['revenue', ['post', 'post']],
            'duplicate event confirmation' => ['confirm', ['confirm', 'confirm']],
            'reconciliation versus event confirmation' => ['mixed', ['post', 'confirm']]];
    }

    #[DataProvider('competingActions')]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_mysql_serializes_accounting_and_completion_requests(string $scenario, array $actions): void
    {
        if (getenv('RUN_MYSQL_CONCURRENCY') !== '1') {
            $this->markTestSkipped('Opt-in RUN_MYSQL_CONCURRENCY=1 memakai senyumin_revenue_testing.');
        }
        $connection = config('database.connections.mysql');
        $connection['url'] = null;
        $connection['database'] = 'information_schema';
        $connection['prefix'] = '';
        config(['database.connections.revenue_test_server' => $connection]);
        try {
            DB::connection('revenue_test_server')->statement('CREATE DATABASE IF NOT EXISTS `senyumin_revenue_testing` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (Throwable $exception) {
            $this->markTestSkipped('MySQL testing tidak tersedia ('.get_class($exception).').');
        }
        $connection['database'] = 'senyumin_revenue_testing';
        $connection['prefix'] = 'r5b_'.bin2hex(random_bytes(3)).'_';
        config(['database.connections.revenue_mysql_testing' => $connection, 'database.default' => 'revenue_mysql_testing']);
        DB::setDefaultConnection('revenue_mysql_testing');
        $db = DB::connection();
        $this->assertSame('senyumin_revenue_testing', $db->getDatabaseName());
        $workers = [];
        $pipes = [];
        try {
            $this->assertSame(0, Artisan::call('migrate', ['--database' => 'revenue_mysql_testing', '--force' => true, '--no-interaction' => true]));
            $admin = User::factory()->admin()->create();
            SocialEventAccountMapping::factory()->create(['updated_by' => $admin->id]);
            $eventDate = $scenario === 'advance' ? now()->addDay()->format('Y-m-d') : now()->subDay()->format('Y-m-d');
            $schedule = EventSchedule::factory()->published()->create(['date' => $eventDate, 'start_time' => '13:00', 'end_time' => '15:00']);
            $paidAt = now()->subDays(2)->startOfDay()->addHours(9);
            $reservation = Reservation::factory()->for($schedule, 'schedule')->create(['status' => 'confirmed', 'paid_at' => $paidAt, 'total' => 300000, 'unit_price' => 300000]);
            $payment = PaymentAttempt::factory()->for($reservation)->operationalVerified()->create(['amount' => 300000, 'effective_paid_at' => $paidAt]);
            if (in_array($scenario, ['confirm', 'revenue'], true)) {
                app(RevenuePosting::class)->process($payment);
            }
            if ($scenario === 'revenue') {
                $schedule->forceFill(['completed_by' => $admin->id, 'completed_at' => now(), 'occurred_on' => $eventDate, 'status' => 'closed'])->save();
            }
            $db->beginTransaction();
            EventSchedule::whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            foreach ($actions as $index => $action) {
                $process = proc_open([PHP_BINARY, base_path('tests/Fixtures/revenue-worker.php')],
                    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $workerPipes,
                    base_path(), null, ['bypass_shell' => true]);
                $this->assertIsResource($process);
                $workers[$index] = $process;
                $pipes[$index] = $workerPipes;
                fwrite($workerPipes[0], json_encode(['connection' => $connection, 'action' => $action, 'admin_id' => $admin->id,
                    'schedule_id' => $schedule->id, 'payment_id' => $payment->id, 'occurred_on' => $eventDate], JSON_THROW_ON_ERROR)."\n");
                fclose($workerPipes[0]);
                stream_set_timeout($workerPipes[1], 20);
            }
            foreach ($pipes as $workerPipes) {
                $this->assertSame("READY\n", fgets($workerPipes[1]));
            }
            $db->commit();
            foreach ($workers as $index => $process) {
                $output = stream_get_contents($pipes[$index][1]);
                $errors = stream_get_contents($pipes[$index][2]);
                fclose($pipes[$index][1]);
                fclose($pipes[$index][2]);
                $exitCode = proc_close($process);
                unset($workers[$index]);
                $this->assertSame(0, $exitCode, $errors);
                $this->assertSame('posted', json_decode(trim($output), true, flags: JSON_THROW_ON_ERROR)['advance']);
            }
            $expected = $scenario === 'advance' ? 1 : 2;
            $this->assertSame($expected, JournalEntry::count());
            $this->assertSame($expected * 2, JournalLine::count());
            $this->assertSame($expected * 300000, (int) JournalLine::sum('debit'));
            $this->assertSame($expected * 300000, (int) JournalLine::sum('credit'));
            $this->assertSame('posted', $payment->fresh()->advance_status);
            if ($expected === 2) {
                $this->assertSame('posted', $payment->fresh()->revenue_status);
                $this->assertSame($eventDate, JournalEntry::where('kind', 'revenue')->sole()->entry_date->format('Y-m-d'));
                $this->assertNotNull($schedule->fresh()->completed_at);
            }
        } finally {
            if ($db->transactionLevel() > 0) {
                $db->rollBack();
            }
            foreach ($workers as $process) {
                proc_terminate($process);
                proc_close($process);
            }
            if ($db->getDatabaseName() === 'senyumin_revenue_testing' && preg_match('/^r5b_[a-f0-9]{6}_$/', $db->getTablePrefix())) {
                foreach (['recovery_reservations', 'reservation_recoveries', 'reservation_emails', 'journal_lines', 'journal_entries', 'social_event_account_mappings', 'event_expenses', 'accounts', 'payment_attempts', 'reservation_tickets', 'reservations',
                    'event_schedule_costs', 'event_schedules', 'event_master_costs', 'event_masters', 'sessions', 'password_reset_tokens', 'users',
                    'job_batches', 'failed_jobs', 'jobs', 'cache_locks', 'cache', 'migrations'] as $table) {
                    Schema::connection('revenue_mysql_testing')->dropIfExists($table);
                }
            }
            DB::disconnect('revenue_mysql_testing');
            DB::disconnect('revenue_test_server');
        }
    }
}
