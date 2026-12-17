<?php

use App\Models\PaymentAttempt;
use App\Support\Payments;
use App\Support\ReservationRecoveryAccess;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$payload = json_decode(fgets(STDIN), true, flags: JSON_THROW_ON_ERROR);
$connection = $payload['connection'];
if ($connection['database'] !== 'senyumin_mail_testing' || ! preg_match('/^m4_[a-f0-9]{6}_$/', $connection['prefix'])) {
    throw new RuntimeException('Worker hanya untuk database email testing.');
}
$app['env'] = 'testing';
config(['database.connections.mail_mysql_testing' => $connection, 'database.default' => 'mail_mysql_testing',
    'reservation_mail.enabled' => true, 'reservation_mail.sandbox_recipients' => ['buyer@example.test'], 'mail.default' => 'array',
    'midtrans.client_key' => 'SB-Mid-client-synthetic-test', 'midtrans.server_key' => 'SB-Mid-server-synthetic-test', 'midtrans.is_production' => false]);
DB::setDefaultConnection('mail_mysql_testing');
DB::connection()->statement('SET SESSION innodb_lock_wait_timeout = 15');
Http::preventStrayRequests();
Http::fake(['api.sandbox.midtrans.com/v2/*/status' => Http::response($payload['provider'] ?? [])]);
fwrite(STDOUT, "READY\n");
fflush(STDOUT);
if ($payload['action'] === 'payment') {
    $app->make(Payments::class)->reconcile(PaymentAttempt::findOrFail($payload['payment_id']));
    echo json_encode(['done' => true], JSON_THROW_ON_ERROR)."\n";
} else {
    $ids = $app->make(ReservationRecoveryAccess::class)->consume($payload['token']);
    echo json_encode(['done' => $ids !== null], JSON_THROW_ON_ERROR)."\n";
}
