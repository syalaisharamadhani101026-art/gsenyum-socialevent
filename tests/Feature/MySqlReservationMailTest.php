<?php

namespace Tests\Feature;

use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\ReservationEmail;
use App\Models\ReservationRecovery;
use App\Models\ReservationTicket;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;
use Throwable;

class MySqlReservationMailTest extends TestCase
{
    public static function races(): array
    {
        return ['duplicate payment confirmation' => ['payment'], 'single use recovery' => ['recovery']];
    }

    #[DataProvider('races')]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_mysql_serializes_confirmation_queueing_and_token_consumption(string $action): void
    {
        if (getenv('RUN_MYSQL_CONCURRENCY') !== '1') {
            $this->markTestSkipped('Opt-in RUN_MYSQL_CONCURRENCY=1 memakai senyumin_mail_testing.');
        }
        $connection = config('database.connections.mysql');
        $connection['url'] = null;
        $connection['database'] = 'information_schema';
        $connection['prefix'] = '';
        config(['database.connections.mail_test_server' => $connection]);
        try {
            DB::connection('mail_test_server')->statement('CREATE DATABASE IF NOT EXISTS `senyumin_mail_testing` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (Throwable $exception) {
            $this->markTestSkipped('MySQL testing tidak tersedia ('.get_class($exception).').');
        }
        $connection['database'] = 'senyumin_mail_testing';
        $connection['prefix'] = 'm4_'.bin2hex(random_bytes(3)).'_';
        config(['database.connections.mail_mysql_testing' => $connection, 'database.default' => 'mail_mysql_testing']);
        DB::setDefaultConnection('mail_mysql_testing');
        $db = DB::connection();
        $workers = [];
        $pipes = [];
        try {
            $this->assertSame(0, Artisan::call('migrate', ['--database' => 'mail_mysql_testing', '--force' => true, '--no-interaction' => true]));
            $schedule = EventSchedule::factory()->published()->create();
            $reservation = Reservation::factory()->for($schedule, 'schedule')->create(['buyer_email' => 'buyer@example.test', 'payment_hold' => true]);
            ReservationTicket::factory()->for($reservation)->create();
            $payment = PaymentAttempt::factory()->for($reservation)->create(['amount' => $reservation->total]);
            $token = bin2hex(random_bytes(32));
            $recovery = new ReservationRecovery;
            $recovery->forceFill(['token_hash' => hash('sha256', $token), 'email_hash' => hash('sha256', $reservation->buyer_email),
                'expires_at' => now()->addMinutes(15), 'prepared_at' => now()])->save();
            $recovery->reservations()->attach($reservation->id);
            $provider = ['order_id' => $payment->order_id, 'gross_amount' => $payment->amount.'.00',
                'transaction_status' => 'settlement', 'transaction_id' => 'synthetic-only', 'currency' => 'IDR', 'payment_type' => 'bank_transfer'];
            $db->beginTransaction();
            if ($action === 'payment') {
                EventSchedule::whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            } else {
                ReservationRecovery::whereKey($recovery->id)->lockForUpdate()->firstOrFail();
            }
            foreach ([0, 1] as $index) {
                $process = proc_open([PHP_BINARY, base_path('tests/Fixtures/reservation-mail-worker.php')],
                    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $workerPipes, base_path(), null, ['bypass_shell' => true]);
                $this->assertIsResource($process);
                $workers[$index] = $process;
                $pipes[$index] = $workerPipes;
                fwrite($workerPipes[0], json_encode(['connection' => $connection, 'action' => $action,
                    'payment_id' => $payment->id, 'provider' => $provider, 'token' => $token], JSON_THROW_ON_ERROR)."\n");
                fclose($workerPipes[0]);
                stream_set_timeout($workerPipes[1], 20);
            }
            foreach ($pipes as $workerPipes) {
                $this->assertSame("READY\n", fgets($workerPipes[1]));
            }
            $db->commit();
            $done = 0;
            foreach ($workers as $index => $process) {
                $output = stream_get_contents($pipes[$index][1]);
                $errors = stream_get_contents($pipes[$index][2]);
                fclose($pipes[$index][1]);
                fclose($pipes[$index][2]);
                $this->assertSame(0, proc_close($process), $errors);
                unset($workers[$index]);
                $done += (int) json_decode(trim($output), true, flags: JSON_THROW_ON_ERROR)['done'];
            }
            if ($action === 'payment') {
                $this->assertSame(2, $done);
                $this->assertSame(1, ReservationEmail::count());
                $this->assertSame(1, DB::table('jobs')->count());
                $this->assertSame('queued', ReservationEmail::sole()->status);
                $this->assertSame('confirmed', $reservation->fresh()->status);
            } else {
                $this->assertSame(1, $done);
                $this->assertNotNull($recovery->fresh()->consumed_at);
            }
        } finally {
            if ($db->transactionLevel() > 0) {
                $db->rollBack();
            }
            foreach ($workers as $process) {
                proc_terminate($process);
                proc_close($process);
            }
            if ($db->getDatabaseName() === 'senyumin_mail_testing' && preg_match('/^m4_[a-f0-9]{6}_$/', $db->getTablePrefix())) {
                foreach (['recovery_reservations', 'reservation_recoveries', 'reservation_emails', 'journal_lines', 'journal_entries',
                    'social_event_account_mappings', 'event_expenses', 'accounts', 'payment_attempts', 'reservation_tickets', 'reservations',
                    'event_schedule_costs', 'event_schedules', 'event_master_costs', 'event_masters', 'sessions', 'password_reset_tokens',
                    'users', 'job_batches', 'failed_jobs', 'jobs', 'cache_locks', 'cache', 'migrations'] as $table) {
                    Schema::connection('mail_mysql_testing')->dropIfExists($table);
                }
            }
        }
    }
}
