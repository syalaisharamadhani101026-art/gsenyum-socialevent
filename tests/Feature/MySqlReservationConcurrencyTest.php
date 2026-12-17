<?php

namespace Tests\Feature;

use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Support\ReserveSeats;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;
use Throwable;

class MySqlReservationConcurrencyTest extends TestCase
{
    public static function simultaneousRequests(): array
    {
        return ['last seat' => [false], 'same form' => [true]];
    }

    #[DataProvider('simultaneousRequests')]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_mysql_serializes_simultaneous_reservations(bool $sameForm): void
    {
        $this->runRace($sameForm);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_mysql_serializes_payment_confirmation_and_last_seat_reservation(): void
    {
        $this->runRace(false, true);
    }

    private function runRace(bool $sameForm, bool $paymentRace = false): void
    {
        if (getenv('RUN_MYSQL_CONCURRENCY') !== '1') {
            $this->markTestSkipped('Opt-in: RUN_MYSQL_CONCURRENCY=1 memakai senyumin_reservation_testing, bukan database lokal.');
        }
        $connection = config('database.connections.mysql');
        $connection['url'] = null;
        $connection['database'] = 'information_schema';
        $connection['prefix'] = '';
        config(['database.connections.reservation_test_server' => $connection]);
        try {
            DB::connection('reservation_test_server')->statement('CREATE DATABASE IF NOT EXISTS `senyumin_reservation_testing` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (Throwable $exception) {
            $this->markTestSkipped('MySQL testing tidak tersedia atau izin membuat database testing tidak tersedia ('.get_class($exception).').');
        }
        $connection['database'] = 'senyumin_reservation_testing';
        $connection['prefix'] = 'r3_'.bin2hex(random_bytes(3)).'_';
        config(['database.connections.reservation_mysql_testing' => $connection, 'database.default' => 'reservation_mysql_testing']);
        DB::setDefaultConnection('reservation_mysql_testing');
        $db = DB::connection();
        $this->assertSame('senyumin_reservation_testing', $db->getDatabaseName());
        $workers = [];
        $pipes = [];

        try {
            $this->assertSame(0, Artisan::call('migrate', ['--database' => 'reservation_mysql_testing', '--force' => true, '--no-interaction' => true]));
            $schedule = EventSchedule::factory()->published()->create(['capacity' => 1]);
            $payment = null;
            if ($paymentRace) {
                $order = app(ReserveSeats::class)->confirm($schedule->id, [
                    'buyer_name' => 'Payment Race', 'buyer_email' => 'race@example.test', 'buyer_whatsapp' => '081234567890',
                    'quantity' => 1, 'holders' => ['Payment Holder'],
                ], 350000, (string) Str::uuid(), hash('sha256', 'payment-race'));
                $order->forceFill(['payment_hold' => true, 'expires_at' => now()->subMinute()])->save();
                $payment = PaymentAttempt::factory()->for($order)->create(['creation_started_at' => now()->subMinutes(30),
                    'creation_claimed_at' => now()->subMinutes(30), 'page_expires_at' => now()->subMinute()]);
            }
            $db->beginTransaction();
            EventSchedule::whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            $sharedToken = (string) Str::uuid();
            foreach ([0, 1] as $index) {
                $process = proc_open([PHP_BINARY, base_path('tests/Fixtures/reservation-worker.php')],
                    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $workerPipes,
                    base_path(), null, ['bypass_shell' => true]);
                $this->assertIsResource($process);
                $workers[$index] = $process;
                $pipes[$index] = $workerPipes;
                fwrite($workerPipes[0], json_encode([
                    'connection' => $connection, 'schedule_id' => $schedule->id,
                    'form_token' => $sameForm ? $sharedToken : (string) Str::uuid(),
                    'owner_hash' => hash('sha256', $sameForm ? 'same-owner' : 'owner-'.$index),
                    'payment_id' => $paymentRace && $index === 0 ? $payment->id : null,
                ], JSON_THROW_ON_ERROR)."\n");
                fclose($workerPipes[0]);
                stream_set_timeout($workerPipes[1], 20);
            }
            foreach ($pipes as $workerPipes) {
                $this->assertSame("READY\n", fgets($workerPipes[1]));
            }
            $db->commit();
            $results = [];
            foreach ($workers as $index => $process) {
                $output = stream_get_contents($pipes[$index][1]);
                $errors = stream_get_contents($pipes[$index][2]);
                fclose($pipes[$index][1]);
                fclose($pipes[$index][2]);
                $exitCode = proc_close($process);
                unset($workers[$index]);
                $this->assertSame(0, $exitCode, $errors);
                $results[] = json_decode(trim($output), true, flags: JSON_THROW_ON_ERROR);
            }
            $this->assertSame(1, Reservation::count());
            $this->assertSame(1, Reservation::firstOrFail()->tickets()->count());
            $this->assertSame(0, $schedule->fresh()->availableSeats());
            $statuses = array_column($results, 'status');
            sort($statuses);
            $this->assertSame($paymentRace ? ['confirmed', 'unavailable'] : ($sameForm ? ['reserved', 'reserved'] : ['reserved', 'unavailable']), $statuses);
            if ($paymentRace) {
                $this->assertSame('confirmed', Reservation::firstOrFail()->status);
                $this->assertSame(1, Reservation::firstOrFail()->tickets()->whereNotNull('code')->count());
                $this->assertSame('success', $payment->fresh()->status);
            }
            if ($sameForm) {
                $this->assertSame($results[0]['id'], $results[1]['id']);
            }
        } finally {
            if ($db->transactionLevel() > 0) {
                $db->rollBack();
            }
            foreach ($workers as $process) {
                proc_terminate($process);
                proc_close($process);
            }
            if ($db->getDatabaseName() === 'senyumin_reservation_testing' && preg_match('/^r3_[a-f0-9]{6}_$/', $db->getTablePrefix())) {
                foreach (['recovery_reservations', 'reservation_recoveries', 'reservation_emails', 'journal_lines', 'journal_entries', 'social_event_account_mappings', 'event_expenses', 'accounts', 'payment_attempts', 'reservation_tickets', 'reservations', 'event_schedule_costs', 'event_schedules',
                    'event_master_costs', 'event_masters', 'sessions', 'password_reset_tokens', 'users',
                    'job_batches', 'failed_jobs', 'jobs', 'cache_locks', 'cache', 'migrations'] as $table) {
                    Schema::connection('reservation_mysql_testing')->dropIfExists($table);
                }
            }
            DB::disconnect('reservation_mysql_testing');
            DB::disconnect('reservation_test_server');
        }
    }
}
