<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\EventExpense;
use App\Models\EventSchedule;
use App\Models\EventScheduleCost;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\User;
use App\Support\ExpensePosting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;
use Throwable;

class MySqlExpenseConcurrencyTest extends TestCase
{
    public static function races(): array
    {
        return ['same expense posted twice' => ['post'], 'same estimate realized twice' => ['create']];
    }

    #[DataProvider('races')]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_mysql_serializes_competing_expense_requests(string $action): void
    {
        if (getenv('RUN_MYSQL_CONCURRENCY') !== '1') {
            $this->markTestSkipped('Opt-in RUN_MYSQL_CONCURRENCY=1 memakai senyumin_expense_testing.');
        }
        $connection = config('database.connections.mysql');
        $connection['url'] = null;
        $connection['database'] = 'information_schema';
        $connection['prefix'] = '';
        config(['database.connections.expense_test_server' => $connection]);
        try {
            DB::connection('expense_test_server')->statement('CREATE DATABASE IF NOT EXISTS `senyumin_expense_testing` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (Throwable $exception) {
            $this->markTestSkipped('MySQL testing tidak tersedia ('.get_class($exception).').');
        }
        $connection['database'] = 'senyumin_expense_testing';
        $connection['prefix'] = 'e5_'.bin2hex(random_bytes(3)).'_';
        config(['database.connections.expense_mysql_testing' => $connection, 'database.default' => 'expense_mysql_testing']);
        DB::setDefaultConnection('expense_mysql_testing');
        $db = DB::connection();
        $this->assertSame('senyumin_expense_testing', $db->getDatabaseName());
        $workers = [];
        $pipes = [];
        try {
            $this->assertSame(0, Artisan::call('migrate', ['--database' => 'expense_mysql_testing', '--force' => true, '--no-interaction' => true]));
            $admin = User::factory()->admin()->create();
            $schedule = EventSchedule::factory()->create();
            $cost = EventScheduleCost::factory()->for($schedule, 'schedule')->create(['amount' => 900000]);
            $data = ['event_schedule_id' => $schedule->id, 'event_schedule_cost_id' => $cost->id,
                'description' => 'Concurrency expense', 'paid_on' => now()->format('Y-m-d'), 'amount' => 850000,
                'expense_account_id' => Account::factory()->create()->id, 'funding_account_id' => Account::factory()->bank()->create()->id];
            $expense = $action === 'post' ? app(ExpensePosting::class)->saveDraft($data, $admin->id) : null;
            $db->beginTransaction();
            EventSchedule::whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            foreach ([0, 1] as $index) {
                $process = proc_open([PHP_BINARY, base_path('tests/Fixtures/expense-worker.php')],
                    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $workerPipes,
                    base_path(), null, ['bypass_shell' => true]);
                $this->assertIsResource($process);
                $workers[$index] = $process;
                $pipes[$index] = $workerPipes;
                fwrite($workerPipes[0], json_encode(['connection' => $connection, 'action' => $action, 'admin_id' => $admin->id,
                    'expense_id' => $expense?->id, 'data' => $data], JSON_THROW_ON_ERROR)."\n");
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
            $this->assertSame(1, EventExpense::count());
            $this->assertSame(900000, $cost->fresh()->amount);
            $statuses = array_column($results, 'status');
            sort($statuses);
            $this->assertSame($action === 'post' ? ['posted', 'posted'] : ['created', 'duplicate'], $statuses);
            $this->assertSame($action === 'post' ? 1 : 0, JournalEntry::count());
            $this->assertSame($action === 'post' ? 2 : 0, JournalLine::count());
            if ($action === 'post') {
                $this->assertSame($results[0]['journal_id'], $results[1]['journal_id']);
                $this->assertSame(850000, (int) JournalLine::sum('debit'));
                $this->assertSame(850000, (int) JournalLine::sum('credit'));
                $this->assertSame('posted', $expense->fresh()->status);
            }
        } finally {
            if ($db->transactionLevel() > 0) {
                $db->rollBack();
            }
            foreach ($workers as $process) {
                proc_terminate($process);
                proc_close($process);
            }
            if ($db->getDatabaseName() === 'senyumin_expense_testing' && preg_match('/^e5_[a-f0-9]{6}_$/', $db->getTablePrefix())) {
                $schema = Schema::connection('expense_mysql_testing');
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
            DB::disconnect('expense_mysql_testing');
            DB::disconnect('expense_test_server');
        }
    }
}
