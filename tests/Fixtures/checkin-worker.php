<?php

use App\Models\User;
use App\Support\TicketCheckin;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$payload = json_decode(fgets(STDIN), true, flags: JSON_THROW_ON_ERROR);
$connection = $payload['connection'];
if ($connection['database'] !== 'senyumin_checkin_testing' || ! preg_match('/^c2_[a-f0-9]{6}_$/', $connection['prefix'])) {
    throw new RuntimeException('Worker dibatasi pada database dan tabel testing check-in.');
}
config(['database.connections.checkin_mysql_testing' => $connection, 'database.default' => 'checkin_mysql_testing']);
DB::setDefaultConnection('checkin_mysql_testing');
DB::connection()->statement('SET SESSION innodb_lock_wait_timeout = 15');
CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 15:00:00', 'Asia/Jakarta'));
fwrite(STDOUT, "READY\n");
fflush(STDOUT);

$checkin = $app->make(TicketCheckin::class);
$admin = User::findOrFail($payload['admin_id']);
$result = $payload['action'] === 'confirm'
    ? $checkin->confirm($payload['ticket_id'], $admin, null)
    : $checkin->undo($payload['ticket_id'], $admin, 'Koreksi bersamaan');
echo json_encode($result, JSON_THROW_ON_ERROR)."\n";
