<?php

use App\Models\PaymentAttempt;
use App\Support\Payments;
use App\Support\ReserveSeats;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$payload = json_decode(fgets(STDIN), true, flags: JSON_THROW_ON_ERROR);
$connection = $payload['connection'];
if ($connection['database'] !== 'senyumin_reservation_testing' || ! preg_match('/^r3_[a-f0-9]{6}_$/', $connection['prefix'])) {
    throw new RuntimeException('Worker dibatasi pada database dan tabel testing.');
}
config(['database.connections.reservation_mysql_testing' => $connection, 'database.default' => 'reservation_mysql_testing']);
DB::setDefaultConnection('reservation_mysql_testing');
DB::connection()->statement('SET SESSION innodb_lock_wait_timeout = 15');
fwrite(STDOUT, "READY\n");
fflush(STDOUT);
try {
    if (! empty($payload['payment_id'])) {
        config(['midtrans.client_key' => 'SB-Mid-client-testing-only', 'midtrans.server_key' => 'SB-Mid-server-testing-only', 'midtrans.is_production' => false]);
        $payment = PaymentAttempt::findOrFail($payload['payment_id']);
        Http::preventStrayRequests();
        Http::fake(['*/status' => Http::response([
            'order_id' => $payment->order_id, 'gross_amount' => $payment->amount.'.00', 'currency' => 'IDR',
            'transaction_status' => 'settlement', 'status_code' => '200', 'transaction_id' => 'mysql-payment-race', 'payment_type' => 'bank_transfer',
        ])]);
        $app->make(Payments::class)->reconcile($payment);
        echo json_encode(['status' => $payment->reservation->fresh()->status, 'id' => $payment->reservation_id], JSON_THROW_ON_ERROR)."\n";
        exit(0);
    }
    $reservation = $app->make(ReserveSeats::class)->confirm($payload['schedule_id'], [
        'buyer_name' => 'Concurrency Test', 'buyer_email' => 'concurrency@example.test',
        'buyer_whatsapp' => '081234567890', 'quantity' => 1, 'holders' => ['Testing Holder'],
    ], 350000, $payload['form_token'], $payload['owner_hash']);
    echo json_encode(['status' => 'reserved', 'id' => $reservation->id], JSON_THROW_ON_ERROR)."\n";
} catch (ValidationException $exception) {
    if (! isset($exception->errors()['quantity'])) {
        throw $exception;
    }
    echo json_encode(['status' => 'unavailable'], JSON_THROW_ON_ERROR)."\n";
}
