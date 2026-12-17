<?php

use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Support\EventCompletion;
use App\Support\RevenuePosting;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$payload = json_decode(fgets(STDIN), true, flags: JSON_THROW_ON_ERROR);
$connection = $payload['connection'];
if ($connection['database'] !== 'senyumin_revenue_testing' || ! preg_match('/^r5b_[a-f0-9]{6}_$/', $connection['prefix'])) {
    throw new RuntimeException('Worker dibatasi pada database dan tabel testing pendapatan.');
}
config(['database.connections.revenue_mysql_testing' => $connection, 'database.default' => 'revenue_mysql_testing']);
DB::setDefaultConnection('revenue_mysql_testing');
DB::connection()->statement('SET SESSION innodb_lock_wait_timeout = 15');
fwrite(STDOUT, "READY\n");
fflush(STDOUT);
if ($payload['action'] === 'confirm') {
    $app->make(EventCompletion::class)->confirm(EventSchedule::findOrFail($payload['schedule_id']), $payload['occurred_on'], $payload['admin_id']);
} else {
    $app->make(RevenuePosting::class)->process(PaymentAttempt::findOrFail($payload['payment_id']), $payload['admin_id']);
}
$payment = PaymentAttempt::findOrFail($payload['payment_id']);
echo json_encode(['advance' => $payment->advance_status, 'revenue' => $payment->revenue_status], JSON_THROW_ON_ERROR)."\n";
