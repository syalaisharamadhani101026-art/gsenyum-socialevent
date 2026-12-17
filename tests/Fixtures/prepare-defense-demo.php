<?php

use App\Models\Account;
use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Models\SocialEventAccountMapping;
use App\Models\User;
use App\Support\AccountingReports;
use App\Support\EventCompletion;
use App\Support\ExpensePosting;
use App\Support\RevenuePosting;
use Database\Seeders\SocialEventCoaSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$database = 'senyumin_defense_demo';
if (getenv('DEFENSE_DEMO') !== '1' || getenv('DB_DATABASE') !== $database || $app->configurationIsCached()) {
    throw new RuntimeException('Fixture hanya boleh dijalankan dengan DEFENSE_DEMO=1, DB_DATABASE=senyumin_defense_demo, tanpa config cache.');
}
$connection = config('database.connections.mysql');
if ($connection['database'] !== $database || ! empty($connection['url'])
    || ! in_array($connection['host'], ['127.0.0.1', 'localhost', '::1'], true)) {
    throw new RuntimeException('Database/DB_URL tidak sesuai lingkungan demo. Tidak ada data yang diubah.');
}
$server = [...$connection, 'database' => 'information_schema', 'url' => null, 'prefix' => ''];
config(['database.connections.defense_demo_server' => $server]);
DB::connection('defense_demo_server')->statement('CREATE DATABASE IF NOT EXISTS `senyumin_defense_demo` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
config(['database.connections.defense_demo' => $connection, 'database.default' => 'defense_demo']);
DB::setDefaultConnection('defense_demo');
if (DB::connection()->getDatabaseName() !== $database) {
    throw new RuntimeException('Koneksi demo tidak sesuai.');
}
if (Artisan::call('migrate', ['--database' => 'defense_demo', '--force' => true, '--no-interaction' => true]) !== 0) {
    throw new RuntimeException('Migrasi database demo gagal.');
}

[$admin, $sandbox, $report] = DB::transaction(function () use ($app): array {
    $app->make(SocialEventCoaSeeder::class)->run();
    $admin = User::where('email', 'admin.sidang@example.test')->first()
        ?? User::factory()->admin()->create(['name' => 'Admin Demo Sidang', 'email' => 'admin.sidang@example.test', 'password' => 'SenyumDemo2026!']);
    $clearing = Account::where('group', Account::MIDTRANS_CLEARING)->firstOrFail();
    $advance = Account::where('group', Account::CUSTOMER_ADVANCE)->firstOrFail();
    $revenue = Account::where('group', Account::EVENT_REVENUE)->firstOrFail();
    $bank = Account::where('group', Account::CASH_BANK)->where('name', 'Bank')->firstOrFail();
    $direct = Account::where('group', Account::DIRECT_EXPENSE)->where('name', 'Beban Konsumsi Peserta')->firstOrFail();
    $operating = Account::where('group', Account::OPERATING_EXPENSE)->where('name', 'Beban Promosi Acara')->firstOrFail();
    if (! SocialEventAccountMapping::find(1)) {
        $mapping = new SocialEventAccountMapping;
        $mapping->forceFill(['id' => 1, 'receipt_account_id' => $clearing->id, 'advance_account_id' => $advance->id,
            'revenue_account_id' => $revenue->id, 'updated_by' => $admin->id])->save();
    }
    $sandbox = EventSchedule::where('slug', 'demo-sandbox-gala')->first()
        ?? EventSchedule::factory()->published()->create(['slug' => 'demo-sandbox-gala', 'title' => 'Demo Reservasi Sandbox — Gala Budaya',
            'description' => 'Data sintetis untuk demo reservasi tiga peserta dan pembayaran Sandbox. Tidak masuk pembukuan operasional.',
            'date' => now('Asia/Jakarta')->addDays(7)->format('Y-m-d'), 'start_time' => '18:00', 'end_time' => '21:00',
            'price' => 100000, 'capacity' => 30]);
    $report = EventSchedule::where('slug', 'demo-laporan-social-event')->first();
    if (! $report) {
        $report = EventSchedule::factory()->published()->create(['slug' => 'demo-laporan-social-event', 'title' => 'Demo Laporan — Fixture Social Event',
            'description' => 'Angka laporan sintetis pada database demo terpisah. Bukan transaksi Production atau hasil pembayaran Sandbox.',
            'date' => now('Asia/Jakarta')->subDay()->format('Y-m-d'), 'start_time' => '13:00', 'end_time' => '15:00']);
        $paidAt = $report->date->subDays(2)->setTime(10, 0);
        $reservation = Reservation::factory()->for($report, 'schedule')->create(['status' => 'confirmed', 'paid_at' => $paidAt,
            'buyer_name' => 'Pembeli Fixture Laporan', 'buyer_email' => 'laporan.fixture@example.test',
            'quantity' => 1, 'unit_price' => 1000000, 'total' => 1000000]);
        ReservationTicket::factory()->for($reservation)->create(['holder_name' => 'Peserta Fixture Laporan', 'code' => 'GS-'.strtoupper(bin2hex(random_bytes(6)))]);
        $payment = PaymentAttempt::factory()->for($reservation)->operationalVerified()->create(['amount' => 1000000,
            'paid_at' => $paidAt, 'effective_paid_at' => $paidAt, 'provider_transaction_id' => 'FIXTURE-ONLY-NO-LIVE-PAYMENT']);
        $app->make(RevenuePosting::class)->process($payment);
        $app->make(EventCompletion::class)->confirm($report, $report->date->format('Y-m-d'), $admin->id);
        $posting = $app->make(ExpensePosting::class);
        foreach ([[$direct, 600000, 'Konsumsi peserta — fixture demo'], [$operating, 100000, 'Promosi acara — fixture demo']] as [$account, $amount, $description]) {
            $expense = $posting->saveDraft(['event_schedule_id' => $report->id, 'description' => $description,
                'paid_on' => $report->date->format('Y-m-d'), 'amount' => $amount,
                'expense_account_id' => $account->id, 'funding_account_id' => $bank->id], $admin->id);
            $posting->post($expense, $admin->id);
        }
    }

    return [$admin, $sandbox, $report];
}, 3);

$filters = ['schedule_id' => $report->id, 'from' => $report->date->format('Y-m-d'), 'to' => $report->date->format('Y-m-d')];
$reports = $app->make(AccountingReports::class);
$profit = $reports->profitLoss($filters);
if ($profit['totals'] !== ['revenue' => 1000000, 'direct' => 600000, 'operating' => 100000, 'unmapped' => 0, 'gross_profit' => 400000, 'operating_profit' => 300000]) {
    throw new RuntimeException('Angka demo yang sudah ada berbeda. Tidak di-reset atau ditimpa; periksa database demo.');
}
$ledger = [];
foreach (['Pendapatan' => Account::EVENT_REVENUE, 'Uang Muka' => Account::CUSTOMER_ADVANCE, 'Bank' => Account::CASH_BANK,
    'Dana Midtrans' => Account::MIDTRANS_CLEARING, 'Beban Langsung' => Account::DIRECT_EXPENSE,
    'Beban Operasional' => Account::OPERATING_EXPENSE] as $label => $group) {
    $account = Account::where('group', $group)->whereHas('journalLines')->firstOrFail();
    $result = $reports->ledger([...$filters, 'account_id' => $account->id]);
    $ledger[$label] = ['account_id' => $account->id, 'opening' => $result['opening'], 'mutation' => $result['totals'], 'closing' => $result['closing']];
}
echo json_encode(['database' => $database, 'admin_email' => $admin->email,
    'sandbox_slug' => $sandbox->slug, 'report_schedule_id' => $report->id, 'report_date' => $report->date->format('Y-m-d'),
    'revenue' => $reports->revenue($filters)['totals'], 'journal' => $reports->journal($filters)['totals'],
    'profit_loss' => $profit['totals'], 'ledger' => $ledger], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL;
