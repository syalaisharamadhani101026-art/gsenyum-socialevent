<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\EventExpense;
use App\Models\EventMaster;
use App\Models\EventSchedule;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\SocialEventAccountMapping;
use App\Models\User;
use App\Support\AccountingReports;
use App\Support\EventCompletion;
use App\Support\ExpensePosting;
use App\Support\ReserveSeats;
use App\Support\RevenuePosting;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class October2026SocialEventDemoSeeder extends Seeder
{
    public const DATABASE = 'senyumin_defense_demo';

    public const MARKER = 'OCT2026-FIXTURE';

    private const EVENTS = [
        ['Public Speaking Workshop', 'Pengembangan Diri', 'Ruang Cempaka', 150000, 'workshop'],
        ['Coffee Brewing Class', 'Kuliner', 'Senyum Coffee Lounge', 200000, 'dining'],
        ['Creative Flower Arrangement', 'Seni & Lokakarya', 'Ruang Melati', 250000, 'workshop'],
        ['Table Manners Class', 'Etiket & Kuliner', 'Restoran Senyum', 175000, 'dining'],
    ];

    private const SCHEDULES = [
        ['2026-10-01', 0, 20, 1800000, 200000],
        ['2026-10-03', 1, 18, 2100000, 250000],
        ['2026-10-08', 2, 16, 2400000, 300000],
        ['2026-10-10', 3, 20, 2000000, 250000],
        ['2026-10-15', 0, 22, 1900000, 220000],
        ['2026-10-17', 1, 20, 2300000, 280000],
        ['2026-10-22', 2, 18, 2600000, 320000],
        ['2026-10-24', 3, 16, 1700000, 200000],
    ];

    public function run(): void
    {
        $this->assertDemoDatabase();
        $summary = DB::transaction(function (): array {
            $admin = User::where('email', 'admin.sidang@example.test')->lockForUpdate()->first();
            if (! $admin || ! $admin->is_admin) {
                throw new RuntimeException('Admin demo belum tersedia. Jalankan fixture prepare-defense-demo.php terlebih dahulu.');
            }
            app(SocialEventCoaSeeder::class)->run();
            $mapping = SocialEventAccountMapping::findOrFail(1);
            $clearing = $this->mappedAccount($mapping->receipt_account_id, Account::MIDTRANS_CLEARING);
            $advance = $this->mappedAccount($mapping->advance_account_id, Account::CUSTOMER_ADVANCE);
            $revenue = $this->mappedAccount($mapping->revenue_account_id, Account::EVENT_REVENUE);
            $bank = $this->account(Account::CASH_BANK, ['bank']);
            $accounts = [
                $this->account(Account::DIRECT_EXPENSE, ['beban honor trainer', 'honor trainer']),
                $this->account(Account::DIRECT_EXPENSE, ['beban sewa alat', 'sewa alat']),
                $this->account(Account::DIRECT_EXPENSE, ['beban konsumsi peserta', 'konsumsi peserta', 'konsumsi acara']),
                $this->account(Account::OPERATING_EXPENSE, ['beban promosi acara', 'promosi acara']),
                $this->account(Account::OPERATING_EXPENSE, ['beban administrasi acara', 'administrasi acara']),
            ];
            $opening = $this->opening($bank, $admin);
            $masters = [];
            foreach (self::EVENTS as $index => [$title, $category, $location, $price, $image]) {
                $attributes = ['title' => $title, 'category' => $category, 'image' => 'images/events/'.$image.'.jpg',
                    'description' => self::MARKER.' — Lokakarya fiktif di Grand Senyum Hotel untuk latihan dan demo tugas akhir. Bukan penjualan atau pembayaran live.'];
                $matches = EventMaster::where('title', $title)->get();
                $this->check($matches->count() <= 1, 'Master dengan judul sama lebih dari satu: '.$title);
                $master = $matches->first() ?? EventMaster::create($attributes);
                $this->attributes($master, $attributes);
                $baseline = self::SCHEDULES[$index];
                $this->costs($master, $this->split($baseline[3] + 100000, $baseline[4] + 50000));
                $masters[$index] = $master;
            }
            $rows = [];
            foreach (self::SCHEDULES as $index => [$date, $event, $sold, $direct, $operating]) {
                $rows[] = $this->schedule($index, $date, $masters[$event], $sold, $direct, $operating, $bank, $accounts,
                    $clearing, $advance, $revenue, $admin);
            }
            $reports = app(AccountingReports::class);
            $filters = ['from' => '2026-10-01', 'to' => '2026-10-31'];
            $expected = ['revenue' => 28700000, 'direct' => 16800000, 'operating' => 2020000, 'unmapped' => 0,
                'gross_profit' => 11900000, 'operating_profit' => 9880000];
            $scenarioTotals = [];
            foreach (array_keys($expected) as $key) {
                $scenarioTotals[$key] = array_sum(array_column(array_column($rows, 'profit'), $key));
            }
            $this->check($scenarioTotals === $expected, 'Total laporan skenario Oktober tidak sesuai target.');
            $bankLedger = $reports->ledger([...$filters, 'account_id' => $bank->id]);
            $this->check($bankLedger['opening'] === 25000000 && $bankLedger['totals'] === ['debit' => 0, 'credit' => 18820000]
                && $bankLedger['closing'] === 6180000, 'Saldo Bank Oktober berbeda; periksa transaksi lain, tidak ditimpa.');

            return ['database' => self::DATABASE, 'marker' => self::MARKER, 'masters' => count($masters), 'schedules' => count($rows),
                'tickets' => array_sum(array_column($rows, 'tickets')), 'reservations' => array_sum(array_column($rows, 'reservations')),
                'expenses' => 40, 'opening_journal_id' => $opening->id, 'bank_account_id' => $bank->id, 'advance_account_id' => $advance->id,
                'scenario_totals' => $scenarioTotals, 'all_october_totals' => $reports->profitLoss($filters)['totals'],
                'bank_opening' => $bankLedger['opening'], 'bank_closing' => $bankLedger['closing'], 'details' => $rows];
        }, 3);
        $this->command?->line(json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    private function assertDemoDatabase(): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'mysql' || $connection->getDatabaseName() !== self::DATABASE
            || ! empty($connection->getConfig('read')) || ! empty($connection->getConfig('write'))
            || ! in_array($connection->getConfig('host'), ['127.0.0.1', 'localhost', '::1'], true)) {
            throw new RuntimeException('Seeder ditolak: hanya MySQL lokal senyumin_defense_demo yang diizinkan.');
        }
        $actual = $connection->selectOne('SELECT DATABASE() AS actual_database', [], false);
        $this->check($actual->actual_database === self::DATABASE, 'Database aktual bukan senyumin_defense_demo. Tidak ada penulisan.');
    }

    private function mappedAccount(int $id, string $group): Account
    {
        $account = Account::findOrFail($id);
        $this->check($account->is_active && $account->group === $group, 'Pemetaan COA demo tidak sesuai atau nonaktif.');

        return $account;
    }

    /** @param list<string> $aliases */
    private function account(string $group, array $aliases): Account
    {
        $matches = Account::where('group', $group)->get()->filter(fn (Account $account): bool => in_array(mb_strtolower(trim($account->name)), $aliases, true));
        $this->check($matches->count() === 1 && $matches->first()->is_active, 'Akun demo harus tunggal dan aktif: '.implode('/', $aliases));

        return $matches->first();
    }

    /** @return list<int> */
    private function split(int $direct, int $operating): array
    {
        return [intdiv($direct * 50, 100), intdiv($direct * 30, 100), intdiv($direct * 20, 100),
            intdiv($operating * 60, 100), intdiv($operating * 40, 100)];
    }

    /** @param list<int> $amounts */
    private function costs(EventMaster|EventSchedule $parent, array $amounts): void
    {
        $names = ['Honor trainer', 'Sewa alat', 'Konsumsi peserta', 'Promosi acara', 'Administrasi acara'];
        if (! $parent->costs()->exists()) {
            $this->check($parent->wasRecentlyCreated, 'Estimasi sumber demo hilang pada '.$parent->title);
            $parent->costs()->createMany(array_map(fn (string $name, int $amount): array => compact('name', 'amount'), $names, $amounts));
        }
        $costs = $parent->costs()->get();
        $this->check($costs->count() === 5, 'Jumlah estimasi berubah pada '.$parent->title);
        foreach ($costs as $index => $cost) {
            $this->attributes($cost, ['name' => $names[$index], 'amount' => $amounts[$index]]);
        }
    }

    /** @param list<Account> $accounts
     * @return array<string, mixed>
     */
    private function schedule(int $index, string $date, EventMaster $master, int $sold, int $direct, int $operating, Account $bank,
        array $accounts, Account $clearing, Account $advance, Account $revenue, User $admin): array
    {
        $event = $index % 4;
        $attributes = [...$master->only(['title', 'category', 'description', 'image']), 'event_master_id' => $master->id,
            'slug' => 'demo-oktober-2026-'.$date, 'date' => $date,
            'start_time' => $event % 2 === 0 ? '18:00:00' : '09:00:00', 'end_time' => $event % 2 === 0 ? '20:00:00' : '12:00:00',
            'location' => self::EVENTS[$event][2].' — Grand Senyum Hotel', 'price' => self::EVENTS[$event][3], 'capacity' => 30];
        $schedule = EventSchedule::where('slug', $attributes['slug'])->first();
        $existing = $schedule !== null;
        if (! $schedule) {
            $schedule = new EventSchedule;
            $schedule->forceFill([...$attributes, 'status' => EventSchedule::PUBLISHED])->save();
        }
        $this->attributes($schedule, $attributes);
        $this->costs($schedule, $this->split($direct + 100000, $operating + 50000));
        $reservations = [];
        $remaining = $sold;
        for ($batch = 1; $remaining > 0; $batch++) {
            $quantity = min($remaining, (($batch - 1) % min(4, config('reservations.max_tickets'))) + 1);
            $reservations[] = $this->reservation($schedule, $batch, $quantity, $existing, $clearing, $advance);
            $remaining -= $quantity;
        }
        $this->check($schedule->reservations()->count() === count($reservations), 'Reservasi tambahan/berubah pada '.$date);
        if (! $existing) {
            $schedule = app(EventCompletion::class)->confirm($schedule, $date, $admin->id);
            $schedule->forceFill(['completed_at' => $schedule->endsAt()->addMinutes(30)])->save();
        }
        $this->attributes($schedule->fresh(), ['status' => EventSchedule::CLOSED, 'occurred_on' => $date,
            'completed_by' => $admin->id, 'completed_at' => $schedule->endsAt()->addMinutes(30)]);
        foreach ($reservations as $reservation) {
            $payment = $reservation->payments()->sole();
            $this->attributes($payment, ['advance_status' => 'posted', 'revenue_status' => 'posted']);
            $advanceJournal = $this->journal($payment->journals()->where('kind', 'advance')->sole(), $clearing, $advance, $reservation->total,
                $payment->effective_paid_at->format('Y-m-d'), $schedule->id);
            $journal = $this->journal($payment->journals()->where('kind', 'revenue')->sole(), $advance, $revenue, $reservation->total, $date, $schedule->id);
            $this->attributes($journal, ['reservation_id' => $reservation->id, 'payment_attempt_id' => $payment->id, 'advance_journal_id' => $advanceJournal->id]);
        }
        $costs = $schedule->costs()->get();
        foreach ($this->split($direct, $operating) as $position => $amount) {
            $data = ['event_schedule_id' => $schedule->id, 'event_schedule_cost_id' => $costs[$position]->id,
                'description' => self::MARKER.' — '.$costs[$position]->name.' / '.$date,
                'paid_on' => $date, 'amount' => $amount, 'expense_account_id' => $accounts[$position]->id, 'funding_account_id' => $bank->id];
            $expense = EventExpense::where('event_schedule_cost_id', $costs[$position]->id)->first();
            if (! $expense && ! $existing) {
                $expense = app(ExpensePosting::class)->saveDraft($data, $admin->id);
                $expense->forceFill(['reference' => 'OCT2026-BEB-'.str_replace('-', '', $date).'-'.($position + 1)])->save();
                app(ExpensePosting::class)->post($expense, $admin->id);
                $expense->forceFill(['created_at' => $schedule->endsAt()->addMinutes(60 + $position),
                    'posted_at' => $schedule->endsAt()->addMinutes(65 + $position)])->save();
            }
            $this->check($expense !== null, 'Realisasi demo hilang: '.$date.'/'.$position);
            $this->attributes($expense->fresh(), [...$data, 'status' => 'posted', 'estimate_name' => $costs[$position]->name,
                'estimate_amount' => $costs[$position]->amount, 'created_by' => $admin->id, 'posted_by' => $admin->id]);
            $this->journal($expense->journal()->sole(), $accounts[$position], $bank, $amount, $date, $schedule->id);
        }
        $this->check($schedule->expenses()->count() === 5 && $schedule->availableSeats() === 30 - $sold, 'Realisasi/kuota berbeda pada '.$date);
        $filters = ['schedule_id' => $schedule->id, 'from' => '2026-10-01', 'to' => '2026-10-31'];
        $reports = app(AccountingReports::class);
        $profit = $reports->profitLoss($filters)['totals'];
        $this->check($profit === ['revenue' => $sold * $schedule->price, 'direct' => $direct, 'operating' => $operating, 'unmapped' => 0,
            'gross_profit' => $sold * $schedule->price - $direct, 'operating_profit' => $sold * $schedule->price - $direct - $operating], 'Laporan per jadwal berbeda: '.$date);
        $this->check($reports->revenue($filters)['totals']['recognized'] === $sold * $schedule->price, 'Pendapatan berbeda: '.$date);
        $this->check($reports->expenses($filters)['totals'] === ['actual' => $direct + $operating, 'estimate' => $direct + $operating + 150000, 'count' => 5], 'Perbandingan estimasi berbeda: '.$date);
        $ledger = $reports->ledger([...$filters, 'account_id' => $advance->id]);
        $this->check($ledger['closing'] === 0 && ($index !== 0 || $ledger['opening'] === -3000000), 'Uang muka tidak sesuai: '.$date);
        $example = $reservations[2] ?? $reservations[0];

        return ['id' => $schedule->id, 'title' => $schedule->title, 'date' => $date, 'tickets' => $sold, 'remaining' => 30 - $sold,
            'reservations' => count($reservations), 'example_reservation_id' => $example->id,
            'example_reservation_code' => $example->code, 'example_email' => $example->buyer_email,
            'example_expense_id' => $schedule->expenses()->orderBy('id')->firstOrFail()->id, 'profit' => $profit];
    }

    private function reservation(EventSchedule $schedule, int $batch, int $quantity, bool $existingSchedule, Account $clearing, Account $advance): Reservation
    {
        $key = self::MARKER.'-'.$schedule->date->format('Ymd').'-'.$batch;
        $digest = hash('sha256', $key);
        $token = substr($digest, 0, 8).'-'.substr($digest, 8, 4).'-4'.substr($digest, 13, 3).'-a'.substr($digest, 17, 3).'-'.substr($digest, 20, 12);
        $bookedAt = $schedule->date->subDays(1)->setTime(9, 0)->addMinutes($batch * 10);
        $paidAt = $bookedAt->addMinutes(5);
        $holders = [];
        $names = ['Ayu', 'Bima', 'Citra', 'Damar', 'Eka', 'Farah', 'Gilang', 'Hana'];
        for ($position = 1; $position <= $quantity; $position++) {
            $holders[] = $names[($batch + $position) % 8].' Demo '.$schedule->date->format('md').' Kelompok '.$batch.' Peserta '.$position;
        }
        $data = ['buyer_name' => 'Pembeli Demo '.$schedule->date->format('md').' Kelompok '.$batch,
            'buyer_email' => 'oktober.'.$schedule->date->format('md').'.'.$batch.'@example.test', 'buyer_whatsapp' => '081200001234',
            'quantity' => $quantity, 'holders' => $holders];
        $reservation = Reservation::where('form_token', $token)->first();
        if (! $reservation && ! $existingSchedule) {
            $reservation = app(ReserveSeats::class)->confirm($schedule->id, $data, $schedule->price, $token, $digest);
            $reservation->forceFill(['code' => 'GS-'.$bookedAt->format('ym').'-'.strtoupper(bin2hex(random_bytes(8))),
                'created_at' => $bookedAt, 'expires_at' => $bookedAt->addMinutes(config('reservations.hold_minutes')),
                'status' => 'confirmed', 'paid_at' => $paidAt])->save();
            foreach ($reservation->tickets as $ticket) {
                $ticket->forceFill(['code' => 'GS-'.strtoupper(bin2hex(random_bytes(6))), 'created_at' => $bookedAt, 'updated_at' => $paidAt])->save();
            }
            PaymentAttempt::factory()->for($reservation)->operationalVerified()->create(['order_id' => 'GSH-'.strtoupper(substr($digest, 0, 32)),
                'provider_transaction_id' => 'FIXTURE-ONLY-NO-LIVE-PAYMENT-'.$key,
                'amount' => $reservation->total, 'created_at' => $bookedAt, 'creation_started_at' => $bookedAt, 'creation_claimed_at' => $bookedAt,
                'page_expires_at' => $bookedAt->addMinutes(29), 'verified_at' => $paidAt, 'paid_at' => $paidAt, 'effective_paid_at' => $paidAt]);
            app(RevenuePosting::class)->process($reservation->payments()->sole());
        }
        $this->check($reservation !== null, 'Reservasi demo hilang: '.$key);
        $this->attributes($reservation->fresh(), [...collect($data)->except('holders')->all(), 'event_schedule_id' => $schedule->id,
            'unit_price' => $schedule->price, 'total' => $quantity * $schedule->price, 'status' => 'confirmed', 'paid_at' => $paidAt,
            'created_at' => $bookedAt, 'form_token' => $token, 'owner_hash' => $digest, 'payment_hold' => false, 'seat_released_at' => null]);
        $tickets = $reservation->tickets()->get();
        $this->check($tickets->count() === $quantity, 'Jumlah tiket berbeda: '.$key);
        foreach ($tickets as $position => $ticket) {
            $this->attributes($ticket, ['position' => $position + 1, 'holder_name' => $holders[$position]]);
            $this->check((bool) preg_match('/^GS-[A-F0-9]{12}$/D', $ticket->code ?? ''), 'Kode tiket belum diterbitkan: '.$key);
        }
        $payment = $reservation->payments()->sole();
        $this->attributes($payment, ['environment' => 'production', 'status' => 'success', 'currency' => 'IDR', 'amount' => $reservation->total,
            'provider_transaction_id' => 'FIXTURE-ONLY-NO-LIVE-PAYMENT-'.$key, 'order_id' => 'GSH-'.strtoupper(substr($digest, 0, 32)),
            'provider_status' => 'settlement', 'effective_time_source' => 'settlement_time', 'payment_type' => 'bank_transfer',
            'effective_paid_at' => $paidAt, 'verified_at' => $paidAt, 'paid_at' => $paidAt, 'advance_status' => 'posted']);
        $journal = $this->journal($payment->journals()->where('kind', 'advance')->sole(), $clearing, $advance, $reservation->total, $paidAt->format('Y-m-d'), $schedule->id);
        $this->attributes($journal, ['reservation_id' => $reservation->id, 'payment_attempt_id' => $payment->id]);

        return $reservation;
    }

    private function opening(Account $bank, User $admin): JournalEntry
    {
        $equity = Account::where('group', Account::DEMO_EQUITY)->where('name', 'Ekuitas Saldo Awal Demo')->first();
        if (! $equity) {
            $code = 3001;
            while (Account::where('code', (string) $code)->exists()) {
                $code++;
            }
            $this->check($code < 4000, 'Tidak ada kode ekuitas demo kosong dalam kelompok 3xxx.');
            $equity = Account::create(['code' => (string) $code, 'name' => 'Ekuitas Saldo Awal Demo', 'group' => Account::DEMO_EQUITY, 'is_active' => true]);
        }
        $this->check($equity->is_active, 'Akun ekuitas demo nonaktif; tidak diubah.');
        $data = ['reference' => 'OCT2026-OPENING-BANK', 'kind' => 'demo_opening', 'entry_date' => '2026-09-29',
            'event_schedule_id' => null, 'description' => self::MARKER.' — Saldo awal Bank Rp25.000.000; lawan Ekuitas Saldo Awal Demo. Bukan penerimaan pelanggan.',
            'posted_by' => $admin->id];
        $journal = JournalEntry::where('reference', $data['reference'])->first();
        if (! $journal) {
            $journal = new JournalEntry;
            $journal->forceFill([...$data, 'created_at' => CarbonImmutable::parse('2026-09-29 08:00:00', 'Asia/Jakarta')])->save();
            foreach ([[$bank, 25000000, 0], [$equity, 0, 25000000]] as $position => [$account, $debit, $credit]) {
                $line = new JournalLine;
                $line->forceFill(['journal_entry_id' => $journal->id, 'position' => $position + 1, 'account_id' => $account->id,
                    'account_code' => $account->code, 'account_name' => $account->name, 'account_group' => $account->group,
                    'debit' => $debit, 'credit' => $credit])->save();
            }
        }
        $this->attributes($journal, [...$data, 'reservation_id' => null, 'event_expense_id' => null, 'payment_attempt_id' => null]);

        return $this->journal($journal, $bank, $equity, 25000000, '2026-09-29', null);
    }

    private function journal(JournalEntry $journal, Account $debit, Account $credit, int $amount, string $date, ?int $scheduleId): JournalEntry
    {
        $this->attributes($journal, ['entry_date' => $date, 'event_schedule_id' => $scheduleId]);
        $lines = $journal->lines()->get();
        $this->check($lines->count() === 2, 'Jumlah baris jurnal berbeda: '.$journal->reference);
        foreach ([[$debit, $amount, 0], [$credit, 0, $amount]] as $position => [$account, $dr, $cr]) {
            $this->attributes($lines[$position], ['position' => $position + 1, 'account_id' => $account->id, 'account_code' => $account->code,
                'account_name' => $account->name, 'account_group' => $account->group, 'debit' => $dr, 'credit' => $cr]);
        }

        return $journal;
    }

    /** @param array<string, mixed> $expected */
    private function attributes(Model $model, array $expected): void
    {
        $model = $model->fresh();
        $candidate = clone $model;
        $candidate->forceFill($expected);
        $dirty = array_intersect_key($candidate->getDirty(), $expected);
        $this->check($dirty === [], 'Konflik sumber demo '.$model->getTable().'#'.$model->getKey().' pada kolom '.implode(', ', array_keys($dirty)).'. Data tidak ditimpa; seluruh run dibatalkan.');
    }

    private function check(bool $valid, string $message): void
    {
        if (! $valid) {
            throw new RuntimeException($message);
        }
    }
}
