<?php

namespace Tests\Feature;

use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;
use Throwable;

class MySqlTicketCheckinConcurrencyTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_mysql_serializes_competing_confirmations_and_cancellation(): void
    {
        if (getenv('RUN_MYSQL_CONCURRENCY') !== '1') {
            $this->markTestSkipped('Opt-in RUN_MYSQL_CONCURRENCY=1 memakai senyumin_checkin_testing.');
        }
        $connection = config('database.connections.mysql');
        $connection['url'] = null;
        $connection['database'] = 'information_schema';
        $connection['prefix'] = '';
        config(['database.connections.checkin_test_server' => $connection]);
        try {
            DB::connection('checkin_test_server')->statement('CREATE DATABASE IF NOT EXISTS `senyumin_checkin_testing` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (Throwable $exception) {
            $this->markTestSkipped('MySQL testing tidak tersedia ('.get_class($exception).').');
        }
        $connection['database'] = 'senyumin_checkin_testing';
        $connection['prefix'] = 'c2_'.bin2hex(random_bytes(3)).'_';
        config(['database.connections.checkin_mysql_testing' => $connection, 'database.default' => 'checkin_mysql_testing']);
        DB::setDefaultConnection('checkin_mysql_testing');
        $database = DB::connection();
        $this->assertSame('senyumin_checkin_testing', $database->getDatabaseName());
        try {
            $this->assertSame(0, Artisan::call('migrate', ['--database' => 'checkin_mysql_testing', '--force' => true, '--no-interaction' => true]));
            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 15:00:00', 'Asia/Jakarta'));
            $admin = User::factory()->admin()->create();
            $schedule = EventSchedule::factory()->published()->create([
                'date' => '2026-12-15', 'start_time' => '15:00', 'end_time' => '17:00', 'capacity' => 1,
            ]);
            $reservation = Reservation::factory()->for($schedule, 'schedule')->create([
                'status' => 'confirmed', 'paid_at' => now(), 'quantity' => 1, 'total' => 350000,
            ]);
            $ticket = ReservationTicket::factory()->for($reservation)->create(['code' => 'GS-RACE12345678']);
            PaymentAttempt::factory()->for($reservation)->create([
                'amount' => 350000, 'status' => 'success', 'verified_at' => now(),
                'paid_at' => now(), 'provider_status' => 'settlement',
            ]);

            $results = $this->race($database, $connection, $schedule, $ticket, $admin, ['confirm', 'confirm']);
            $this->assertSame(['success', 'warning'], $this->levels($results));
            $this->assertTrue($ticket->fresh()->isCheckedIn());
            $this->assertSame(['confirmed'], $this->actions($ticket));

            $results = $this->race($database, $connection, $schedule, $ticket, $admin, ['confirm', 'undo']);
            $levels = $this->levels($results);
            $this->assertContains('info', $levels);
            if (in_array('success', $levels, true)) {
                $this->assertTrue($ticket->fresh()->isCheckedIn());
                $this->assertSame(['confirmed', 'cancelled', 'confirmed'], $this->actions($ticket));
            } else {
                $this->assertSame(['info', 'warning'], $levels);
                $this->assertFalse($ticket->fresh()->isCheckedIn());
                $this->assertSame(['confirmed', 'cancelled'], $this->actions($ticket));
            }
        } finally {
            CarbonImmutable::setTestNow();
            if ($database->transactionLevel() > 0) {
                $database->rollBack();
            }
            if ($database->getDatabaseName() === 'senyumin_checkin_testing' && preg_match('/^c2_[a-f0-9]{6}_$/', $database->getTablePrefix())) {
                $database->statement('SET FOREIGN_KEY_CHECKS=0');
                foreach (['ticket_checkin_actions', 'banquet_inquiries', 'event_categories', 'recovery_reservations',
                    'reservation_recoveries', 'reservation_emails', 'journal_lines', 'journal_entries',
                    'social_event_account_mappings', 'event_expenses', 'accounts', 'payment_attempts',
                    'reservation_tickets', 'reservations', 'event_schedule_costs', 'event_schedules',
                    'event_master_costs', 'event_masters', 'sessions', 'password_reset_tokens', 'users',
                    'job_batches', 'failed_jobs', 'jobs', 'cache_locks', 'cache', 'migrations'] as $table) {
                    Schema::connection('checkin_mysql_testing')->dropIfExists($table);
                }
                $database->statement('SET FOREIGN_KEY_CHECKS=1');
            }
            DB::disconnect('checkin_mysql_testing');
            DB::disconnect('checkin_test_server');
        }
    }

    /** @param array<string, mixed> $connection
     * @param  array{0: string, 1: string}  $actions
     * @return array<int, array{level: string, message: string}>
     */
    private function race($database, array $connection, EventSchedule $schedule, ReservationTicket $ticket, User $admin, array $actions): array
    {
        $workers = [];
        $pipes = [];
        $database->beginTransaction();
        EventSchedule::whereKey($schedule->id)->lockForUpdate()->firstOrFail();
        try {
            foreach ($actions as $index => $action) {
                $process = proc_open([PHP_BINARY, base_path('tests/Fixtures/checkin-worker.php')],
                    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $workerPipes,
                    base_path(), null, ['bypass_shell' => true]);
                $this->assertIsResource($process);
                $workers[$index] = $process;
                $pipes[$index] = $workerPipes;
                fwrite($workerPipes[0], json_encode(['connection' => $connection, 'action' => $action,
                    'ticket_id' => $ticket->id, 'admin_id' => $admin->id], JSON_THROW_ON_ERROR)."\n");
                fclose($workerPipes[0]);
                stream_set_timeout($workerPipes[1], 20);
            }
            foreach ($pipes as $workerPipes) {
                $this->assertSame("READY\n", fgets($workerPipes[1]));
            }
            $database->commit();
            $results = [];
            foreach ($workers as $index => $process) {
                $output = stream_get_contents($pipes[$index][1]);
                $errors = stream_get_contents($pipes[$index][2]);
                fclose($pipes[$index][1]);
                fclose($pipes[$index][2]);
                $this->assertSame(0, proc_close($process), $errors);
                unset($workers[$index]);
                $results[] = json_decode(trim($output), true, flags: JSON_THROW_ON_ERROR);
            }

            return $results;
        } finally {
            if ($database->transactionLevel() > 0) {
                $database->rollBack();
            }
            foreach ($workers as $process) {
                proc_terminate($process);
                proc_close($process);
            }
        }
    }

    /** @param array<int, array{level: string, message: string}> $results
     * @return array<int, string>
     */
    private function levels(array $results): array
    {
        $levels = array_column($results, 'level');
        sort($levels);

        return $levels;
    }

    /** @return array<int, string> */
    private function actions(ReservationTicket $ticket): array
    {
        return DB::table('ticket_checkin_actions')->where('reservation_ticket_id', $ticket->id)
            ->orderBy('id')->pluck('action')->all();
    }
}
