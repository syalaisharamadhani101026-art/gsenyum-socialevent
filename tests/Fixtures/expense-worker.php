<?php

use App\Models\EventExpense;
use App\Support\ExpensePosting;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$payload = json_decode(fgets(STDIN), true, flags: JSON_THROW_ON_ERROR);
$connection = $payload['connection'];
if ($connection['database'] !== 'senyumin_expense_testing' || ! preg_match('/^e5_[a-f0-9]{6}_$/', $connection['prefix'])) {
    throw new RuntimeException('Worker dibatasi pada database dan tabel testing beban.');
}
config(['database.connections.expense_mysql_testing' => $connection, 'database.default' => 'expense_mysql_testing']);
DB::setDefaultConnection('expense_mysql_testing');
DB::connection()->statement('SET SESSION innodb_lock_wait_timeout = 15');
fwrite(STDOUT, "READY\n");
fflush(STDOUT);
try {
    if ($payload['action'] === 'post') {
        $journal = $app->make(ExpensePosting::class)->post(EventExpense::findOrFail($payload['expense_id']), $payload['admin_id']);
        echo json_encode(['status' => 'posted', 'journal_id' => $journal->id], JSON_THROW_ON_ERROR)."\n";
    } else {
        $expense = $app->make(ExpensePosting::class)->saveDraft($payload['data'], $payload['admin_id']);
        echo json_encode(['status' => 'created', 'id' => $expense->id], JSON_THROW_ON_ERROR)."\n";
    }
} catch (ValidationException $exception) {
    if (! isset($exception->errors()['event_schedule_cost_id'])) {
        throw $exception;
    }
    echo json_encode(['status' => 'duplicate'], JSON_THROW_ON_ERROR)."\n";
}
