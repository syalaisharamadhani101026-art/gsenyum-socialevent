<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\EventExpense;
use App\Models\EventSchedule;
use App\Models\EventScheduleCost;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Models\SocialEventAccountMapping;
use App\Models\User;
use App\Support\AccountingReports;
use App\Support\EventCompletion;
use App\Support\ExpensePosting;
use App\Support\RevenuePosting;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function fixture(): array
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-08 10:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        SocialEventAccountMapping::factory()->create(['updated_by' => $admin->id]);

        return ['admin' => $admin,
            'schedule' => EventSchedule::factory()->published()->create(['date' => '2026-10-05', 'start_time' => '13:00', 'end_time' => '15:00', 'capacity' => 30]),
            'direct' => Account::factory()->create(),
            'operating' => Account::factory()->create(['group' => Account::OPERATING_EXPENSE]),
            'bank' => Account::factory()->bank()->create()];
    }

    private function payment(EventSchedule $schedule, int $amount, int $quantity, string $environment = 'production'): PaymentAttempt
    {
        $paidAt = $schedule->date->subDay()->setTime(10, 0)->setTimezone('Asia/Jakarta');
        $reservation = Reservation::factory()->for($schedule, 'schedule')->create(['status' => 'confirmed', 'paid_at' => $paidAt,
            'quantity' => $quantity, 'unit_price' => intdiv($amount, $quantity), 'total' => $amount]);
        for ($position = 1; $position <= $quantity; $position++) {
            ReservationTicket::factory()->for($reservation)->create(['position' => $position, 'code' => 'GS-'.str_pad((string) $reservation->id, 6, '0', STR_PAD_LEFT).str_pad((string) $position, 6, '0', STR_PAD_LEFT)]);
        }
        $payment = PaymentAttempt::factory()->for($reservation)->operationalVerified()->create(['amount' => $amount,
            'effective_paid_at' => $paidAt, 'paid_at' => $paidAt, 'environment' => $environment]);
        app(RevenuePosting::class)->process($payment);

        return $payment->fresh();
    }

    private function complete(array $context, EventSchedule $schedule, ?string $occurredOn = null): void
    {
        app(EventCompletion::class)->confirm($schedule, $occurredOn ?? $schedule->date->format('Y-m-d'), $context['admin']->id);
    }

    private function expense(array $context, int $amount, string $date, string $account = 'direct', bool $post = true): EventExpense
    {
        $cost = EventScheduleCost::factory()->for($context['schedule'], 'schedule')->create(['amount' => $amount + 50000]);
        $posting = app(ExpensePosting::class);
        $expense = $posting->saveDraft(['event_schedule_id' => $context['schedule']->id, 'event_schedule_cost_id' => $cost->id,
            'description' => 'Beban pengujian dashboard', 'paid_on' => $date, 'amount' => $amount,
            'expense_account_id' => $context[$account]->id, 'funding_account_id' => $context['bank']->id], $context['admin']->id);
        if ($post) {
            $posting->post($expense, $context['admin']->id);
        }

        return $expense->fresh();
    }

    public function test_monthly_cards_and_weekly_points_match_reports_and_count_performances_not_masters(): void
    {
        $context = $this->fixture();
        $second = EventSchedule::factory()->published()->for($context['schedule']->master, 'master')->create(['date' => '2026-10-15', 'capacity' => 30]);
        $this->payment($context['schedule'], 600000, 6);
        $this->payment($second, 900000, 9);
        $this->complete($context, $context['schedule']);
        $this->complete($context, $second);
        $this->expense($context, 850000, '2026-10-08');
        $this->expense($context, 100000, '2026-10-24', 'operating');
        $this->expense($context, 999000, '2026-10-10', post: false);
        $this->expense($context, 200000, '2026-09-30');
        $old = EventSchedule::factory()->published()->create(['date' => '2026-09-20', 'capacity' => 90]);
        $this->payment($old, 200000, 2);
        $this->complete($context, $old);
        $future = EventSchedule::factory()->published()->create(['date' => '2026-11-20']);
        $this->payment($future, 300000, 3);
        Reservation::factory()->for($context['schedule'], 'schedule')->create(['quantity' => 4, 'payment_hold' => true]);
        $filters = ['from' => '2026-10-01', 'to' => '2026-10-31'];

        $response = $this->get(route('admin.dashboard', $filters))->assertOk()->assertSee('Rp 1.500.000')
            ->assertSee('Rp 950.000')->assertSee('Rp 550.000')->assertSee('15 dari 60')->assertSee('25,0%')
            ->assertDontSee('Acara Terdekat')->assertDontSee('Kelola Acara')->assertDontSee('Simulasi laporan');

        $financials = $response->viewData('financials');
        $this->assertSame(1500000, $financials['revenue']);
        $this->assertSame(950000, $financials['expenses']);
        $this->assertSame(550000, $financials['operating_profit']);
        $this->assertSame(['performances' => 2, 'capacity' => 60, 'sold' => 15, 'unfilled' => 45, 'sandbox' => 0,
            'checked_in' => 0, 'occupancy' => 25.0, 'attendance' => 0.0], $response->viewData('tickets'));
        $buckets = $response->viewData('trend')['buckets'];
        $this->assertSame([600000, 0, 900000, 0, 0], array_column($buckets, 'revenue'));
        $this->assertSame([0, 850000, 0, 100000, 0], array_column($buckets, 'expenses'));
        $reports = app(AccountingReports::class);
        $this->assertSame($reports->revenue($filters)['totals']['recognized'], $financials['revenue']);
        $this->assertSame($reports->expenses($filters)['totals']['actual'], $financials['expenses']);
        $this->assertSame($reports->profitLoss($filters)['totals']['operating_profit'], $financials['operating_profit']);
    }

    public static function presets(): array
    {
        return ['default' => [[], 'this_month', '2026-11-01', '2026-11-30', 200000],
            'this month overrides stale dates' => [['period' => 'this_month', 'from' => '2026-10-01', 'to' => '2026-10-31'], 'this_month', '2026-11-01', '2026-11-30', 200000],
            'last month' => [['period' => 'last_month'], 'last_month', '2026-10-01', '2026-10-31', 100000],
            'manual' => [['period' => 'custom', 'from' => '2026-10-05', 'to' => '2026-10-05'], 'custom', '2026-10-05', '2026-10-05', 100000]];
    }

    #[DataProvider('presets')]
    public function test_period_controls_apply_to_cards_charts_and_capacity(array $query, string $period, string $from, string $to, int $amount): void
    {
        $context = $this->fixture();
        $november = EventSchedule::factory()->published()->create(['date' => '2026-11-05', 'capacity' => 30]);
        $this->payment($context['schedule'], 100000, 1);
        $this->payment($november, 200000, 1);
        $this->complete($context, $context['schedule']);
        $this->complete($context, $november);
        $this->expense($context, 10000, '2026-10-05');
        $this->expense([...$context, 'schedule' => $november], 20000, '2026-11-05');

        $response = $this->get(route('admin.dashboard', $query))->assertOk()
            ->assertViewHas('filters', compact('period', 'from', 'to'));

        $this->assertSame($amount, $response->viewData('financials')['revenue']);
        $this->assertSame(intdiv($amount, 10), $response->viewData('financials')['expenses']);
        $this->assertSame($amount, array_sum(array_column($response->viewData('trend')['buckets'], 'revenue')));
        $this->assertSame(intdiv($amount, 10), array_sum(array_column($response->viewData('trend')['buckets'], 'expenses')));
        $this->assertSame(1, $response->viewData('tickets')['performances']);
        $this->assertSame(1, $response->viewData('tickets')['sold']);
    }

    public function test_reset_link_returns_to_current_wib_month_across_utc_boundary_and_last_month_crosses_year(): void
    {
        $this->fixture();
        $this->travelTo(CarbonImmutable::parse('2026-12-31 17:00:00', 'UTC'));
        $this->get('/admin?from=2026-10-01&to=2026-10-31')->assertOk()
            ->assertSee('href="'.route('admin.dashboard').'">Reset</a>', false);

        $this->get('/admin')->assertOk()->assertViewHas('filters', ['period' => 'this_month', 'from' => '2027-01-01', 'to' => '2027-01-31']);
        $this->get('/admin?period=last_month')->assertOk()->assertViewHas('filters', ['period' => 'last_month', 'from' => '2026-12-01', 'to' => '2026-12-31']);
    }

    public function test_actual_occurrence_date_counts_even_when_schedule_and_confirmation_are_other_months(): void
    {
        $context = $this->fixture();
        $context['schedule']->forceFill(['date' => '2026-09-30'])->save();
        $this->payment($context['schedule'], 300000, 3);
        $this->complete($context, $context['schedule'], '2026-10-01');
        EventSchedule::factory()->published()->create(['date' => '2026-10-20', 'capacity' => 200]);

        $response = $this->get('/admin?period=last_month')->assertOk();

        $this->assertSame(1, $response->viewData('tickets')['performances']);
        $this->assertSame(30, $response->viewData('tickets')['capacity']);
        $this->assertSame(300000, $response->viewData('financials')['revenue']);
    }

    public function test_paid_sandbox_tickets_are_labelled_without_adding_operational_income_and_holds_are_excluded(): void
    {
        $context = $this->fixture();
        $this->payment($context['schedule'], 300000, 3, 'sandbox');
        Reservation::factory()->for($context['schedule'], 'schedule')->create(['quantity' => 4]);
        Reservation::factory()->for($context['schedule'], 'schedule')->expired()->create(['quantity' => 5, 'payment_hold' => true]);
        Reservation::factory()->for($context['schedule'], 'schedule')->create(['quantity' => 6, 'status' => 'review']);
        $this->complete($context, $context['schedule']);

        $response = $this->get('/admin?period=last_month')->assertOk()->assertSee('Termasuk 3 tiket Sandbox')->assertSee('3 dari 30');

        $this->assertSame(0, $response->viewData('financials')['revenue']);
        $this->assertSame(0, $response->viewData('financials')['operating_profit']);
        $this->assertSame(3, $response->viewData('tickets')['sold']);
        $this->assertSame(10.0, $response->viewData('tickets')['occupancy']);
        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_unmapped_posted_expense_withholds_profit_and_keeps_journal_basis(): void
    {
        $context = $this->fixture();
        $expense = $this->expense($context, 850000, '2026-10-05');
        $expense->journal->lines()->where('account_id', $context['direct']->id)->update(['account_group' => 'unmapped']);

        $response = $this->get('/admin?period=last_month')->assertOk()->assertSee('Belum lengkap')->assertSee('Rp 850.000');

        $this->assertFalse($response->viewData('financials')['complete']);
        $this->assertNull($response->viewData('financials')['operating_profit']);
        $this->assertSame(850000, $response->viewData('financials')['unmapped']);
        $this->assertSame(850000, $response->viewData('financials')['expenses']);
        $this->assertSame(850000, app(AccountingReports::class)->profitLoss(['from' => '2026-10-01', 'to' => '2026-10-31'])['totals']['unmapped']);
        $this->assertSame(0, app(AccountingReports::class)->expenses(['from' => '2026-10-01', 'to' => '2026-10-31'])['totals']['actual']);
    }

    public function test_empty_period_and_zero_capacity_show_empty_states_without_dividing_by_zero(): void
    {
        $context = $this->fixture();
        $context['schedule']->forceFill(['capacity' => 0])->save();
        $this->complete($context, $context['schedule']);

        $response = $this->get('/admin?period=last_month')->assertOk()->assertSee('Belum ada transaksi pada periode ini.')
            ->assertSee('Belum ada pelaksanaan dengan kapasitas')->assertDontSee('NaN')->assertDontSee('INF');

        $this->assertSame(1, $response->viewData('tickets')['performances']);
        $this->assertNull($response->viewData('tickets')['occupancy']);
        $this->get('/admin')->assertOk()->assertViewHas('tickets', ['performances' => 0, 'capacity' => 0, 'sold' => 0, 'unfilled' => 0, 'sandbox' => 0,
            'checked_in' => 0, 'occupancy' => null, 'attendance' => 0.0]);
    }

    public function test_multi_month_trend_uses_source_dates_and_reconciles_to_cards(): void
    {
        $context = $this->fixture();
        $this->payment($context['schedule'], 300000, 3);
        $this->complete($context, $context['schedule']);
        $this->expense($context, 850000, '2026-09-30');

        $response = $this->get('/admin?from=2026-09-15&to=2026-10-20')->assertOk();

        $trend = $response->viewData('trend');
        $this->assertSame('Per bulan', $trend['grouping']);
        $this->assertSame([0, 300000], array_column($trend['buckets'], 'revenue'));
        $this->assertSame([850000, 0], array_column($trend['buckets'], 'expenses'));
        $this->assertSame('2026-09-15', $trend['buckets'][0]['from']);
        $this->assertSame('2026-10-20', $trend['buckets'][1]['to']);
        $this->assertSame(-550000, $response->viewData('financials')['operating_profit']);
        $this->get('/admin?from=2025-01-01&to=2026-12-31')->assertOk()->assertViewHas('trend', fn (array $trend): bool => count($trend['buckets']) === 6);
    }

    public function test_totals_and_chart_points_include_all_transactions_beyond_report_pagination(): void
    {
        $context = $this->fixture();
        for ($index = 0; $index < 16; $index++) {
            $this->payment($context['schedule'], 100000, 1);
            $this->expense($context, 10000, '2026-10-05');
        }
        $this->complete($context, $context['schedule']);

        $response = $this->get('/admin?period=last_month')->assertOk();

        $this->assertSame(1600000, $response->viewData('financials')['revenue']);
        $this->assertSame(160000, $response->viewData('financials')['expenses']);
        $this->assertSame(1600000, array_sum(array_column($response->viewData('trend')['buckets'], 'revenue')));
        $this->assertSame(160000, array_sum(array_column($response->viewData('trend')['buckets'], 'expenses')));
        $this->assertSame(16, $response->viewData('tickets')['sold']);
    }

    public function test_financial_cards_and_trend_follow_journal_date_while_expense_report_uses_paid_date(): void
    {
        $context = $this->fixture();
        $expense = $this->expense($context, 850000, '2026-10-05');

        $october = $this->get('/admin?period=last_month')->assertOk();
        $this->assertSame(850000, $october->viewData('financials')['expenses']);
        $this->assertSame(850000, array_sum(array_column($october->viewData('trend')['buckets'], 'expenses')));
        $this->assertSame(850000, app(AccountingReports::class)->expenses(['from' => '2026-10-01', 'to' => '2026-10-31'])['totals']['actual']);
        $this->assertSame('2026-10-05', $expense->journal->entry_date->format('Y-m-d'));
        $this->assertSame('2026-11-08', $expense->posted_at->setTimezone('Asia/Jakarta')->format('Y-m-d'));

        $expense->journal->forceFill(['entry_date' => '2026-11-02'])->save();
        $october = $this->get('/admin?period=last_month')->assertOk();
        $november = $this->get('/admin')->assertOk();
        $this->assertSame(0, $october->viewData('financials')['expenses']);
        $this->assertSame(850000, $november->viewData('financials')['expenses']);
        $this->assertSame(850000, array_sum(array_column($november->viewData('trend')['buckets'], 'expenses')));
        $this->assertSame(850000, app(AccountingReports::class)->expenses(['from' => '2026-10-01', 'to' => '2026-10-31'])['totals']['actual']);
        $this->assertSame(850000, app(AccountingReports::class)->profitLoss(['from' => '2026-11-01', 'to' => '2026-11-30'])['totals']['direct']);
    }

    public function test_dss_uses_issued_tickets_current_checkin_and_journal_facts_without_old_thresholds(): void
    {
        $context = $this->fixture();
        $payment = $this->payment($context['schedule'], 300000, 3);
        $this->complete($context, $context['schedule']);
        $this->expense($context, 100000, '2026-10-05');
        $this->expense($context, 999000, '2026-10-06', post: false);
        PaymentAttempt::factory()->for($payment->reservation)->operationalVerified()->create(['amount' => 300000]);
        Reservation::factory()->for($context['schedule'], 'schedule')->create(['quantity' => 5, 'status' => 'pending']);
        $payment->reservation->tickets()->first()->forceFill(['checked_in_at' => now()])->save();
        $future = EventSchedule::factory()->published()->create(['date' => '2026-11-20', 'capacity' => 20]);
        $this->payment($future, 100000, 1, 'sandbox');

        $response = $this->get('/admin?period=custom&from=2026-10-01&to=2026-11-30')->assertOk()
            ->assertDontSee('High Yield')->assertDontSee('Cinematic Yoga')->assertSee('Belum dimulai');
        $metrics = collect($response->viewData('dss')['eventMetrics']->items())->keyBy('id');
        $completed = $metrics[$context['schedule']->id];
        $upcoming = $metrics[$future->id];
        $this->assertSame(3, $completed['sold']);
        $this->assertSame(1, $completed['checked_in']);
        $this->assertSame(33.3, $completed['attendance']);
        $this->assertSame(300000, $completed['revenue']);
        $this->assertSame(100000, $completed['expenses']);
        $this->assertSame(200000, $completed['profit']);
        $this->assertSame('Selisih jurnal tercatat', $completed['financial_note']);
        $this->assertSame('Mendatang', $upcoming['state']);
        $this->assertSame(1, $upcoming['sold']);
        $this->assertSame(1, $upcoming['sandbox']);
        $this->assertNull($upcoming['attendance']);
        $this->assertNull($upcoming['profit']);
        $this->assertSame('Belum ada pendapatan diakui', $upcoming['financial_note']);
        $this->assertSame(3, $response->viewData('dss')['totalSoldTickets']);
        $this->assertSame(1, $response->viewData('dss')['totalCheckedInTickets']);
        $this->assertSame(33.3, $response->viewData('dss')['overallAttendanceRate']);
    }

    public function test_schedule_filter_is_shared_by_finance_capacity_and_dss(): void
    {
        $context = $this->fixture();
        $other = EventSchedule::factory()->published()->create(['date' => '2026-10-12', 'capacity' => 80]);
        $this->payment($context['schedule'], 300000, 3);
        $this->payment($other, 500000, 5);
        $this->complete($context, $context['schedule']);
        $this->complete($context, $other);
        $this->expense($context, 100000, '2026-10-05');

        $response = $this->get(route('admin.dashboard', ['period' => 'last_month', 'schedule_id' => $context['schedule']->id]))->assertOk();
        $this->assertSame(300000, $response->viewData('financials')['revenue']);
        $this->assertSame(100000, $response->viewData('financials')['expenses']);
        $this->assertSame(200000, $response->viewData('financials')['operating_profit']);
        $this->assertSame(1, $response->viewData('tickets')['performances']);
        $this->assertSame(30, $response->viewData('tickets')['capacity']);
        $this->assertSame(3, $response->viewData('tickets')['sold']);
        $this->assertSame(1, $response->viewData('dss')['schedules']);
        $this->assertSame($context['schedule']->id, $response->viewData('dss')['eventMetrics']->items()[0]['id']);
        $this->assertSame(300000, array_sum(array_column($response->viewData('trend')['buckets'], 'revenue')));
        $this->assertSame(100000, array_sum(array_column($response->viewData('trend')['buckets'], 'expenses')));
        $periodFilters = ['from' => '2026-10-01', 'to' => '2026-10-31', 'schedule_id' => $context['schedule']->id];
        $response->assertSee('href="'.e(route('admin.reports.revenue', $periodFilters)).'"', false)
            ->assertSee('href="'.e(route('admin.reports.profit-loss', $periodFilters)).'"', false)
            ->assertSee('href="'.e(route('admin.reports.revenue', ['schedule_id' => $context['schedule']->id, 'from' => '1900-01-01', 'to' => '9999-12-31'])).'"', false)
            ->assertSee('Keuangan periode')->assertSee('Pelaksanaan dan tiket')->assertSee('Rincian per acara');
    }

    public function test_dss_paginates_schedules_without_changing_period_totals(): void
    {
        $context = $this->fixture();
        for ($index = 0; $index < 11; $index++) {
            EventSchedule::factory()->published()->create(['date' => '2026-10-'.str_pad((string) ($index + 6), 2, '0', STR_PAD_LEFT)]);
        }
        $this->payment($context['schedule'], 300000, 3);
        $this->complete($context, $context['schedule']);

        $first = $this->get('/admin?period=last_month')->assertOk();
        $second = $this->get('/admin?period=last_month&page=2')->assertOk();

        $this->assertSame(12, $first->viewData('dss')['schedules']);
        $this->assertCount(10, $first->viewData('dss')['eventMetrics']->items());
        $this->assertCount(2, $second->viewData('dss')['eventMetrics']->items());
        $this->assertSame(300000, $first->viewData('financials')['revenue']);
        $this->assertSame(300000, $second->viewData('financials')['revenue']);
        $this->assertSame(3, $second->viewData('dss')['totalSoldTickets']);
        $second->assertSee('period=last_month', false);
    }

    public function test_dss_distinguishes_future_ongoing_finished_and_confirmed_schedules(): void
    {
        $context = $this->fixture();
        $future = EventSchedule::factory()->published()->create(['date' => '2026-11-09', 'start_time' => '09:00', 'end_time' => '11:00']);
        $ongoing = EventSchedule::factory()->published()->create(['date' => '2026-11-08', 'start_time' => '09:00', 'end_time' => '11:00']);
        $finished = EventSchedule::factory()->closed()->create(['date' => '2026-11-07', 'start_time' => '09:00', 'end_time' => '11:00']);
        $confirmed = EventSchedule::factory()->closed()->create(['date' => '2026-11-06', 'start_time' => '09:00', 'end_time' => '11:00']);
        $this->complete($context, $confirmed);

        $response = $this->get('/admin?period=custom&from=2026-11-01&to=2026-11-30')->assertOk();
        $metrics = collect($response->viewData('dss')['eventMetrics']->items())->keyBy('id');

        $this->assertSame('Mendatang', $metrics[$future->id]['state']);
        $this->assertNull($metrics[$future->id]['attendance']);
        $this->assertSame('Berlangsung', $metrics[$ongoing->id]['state']);
        $this->assertSame('Selesai; belum dikonfirmasi', $metrics[$finished->id]['state']);
        $this->assertSame('Terlaksana', $metrics[$confirmed->id]['state']);
        $this->assertNull($metrics[$confirmed->id]['profit']);
    }

    public function test_dashboard_reads_current_checkin_state_without_writing_transactions(): void
    {
        $context = $this->fixture();
        $payment = $this->payment($context['schedule'], 300000, 3);
        $this->complete($context, $context['schedule']);
        $ticket = $payment->reservation->tickets()->firstOrFail();
        $tables = ['reservations', 'reservation_tickets', 'payment_attempts', 'event_expenses', 'journal_entries', 'journal_lines', 'ticket_checkin_actions'];
        $before = collect($tables)->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()])->all();

        $ticket->forceFill(['checked_in_at' => now()])->save();
        $checkedIn = $this->get('/admin?period=last_month')->assertOk();
        $this->assertSame(1, $checkedIn->viewData('tickets')['checked_in']);
        $this->assertSame(1, $checkedIn->viewData('dss')['totalCheckedInTickets']);

        $ticket->forceFill(['checked_in_at' => null])->save();
        $cancelled = $this->get('/admin?period=last_month')->assertOk();
        $this->assertSame(0, $cancelled->viewData('tickets')['checked_in']);
        $this->assertSame(0, $cancelled->viewData('dss')['totalCheckedInTickets']);

        $ticket->forceFill(['checked_in_at' => now()])->save();
        $rechecked = $this->get('/admin?period=last_month')->assertOk();
        $this->assertSame(1, $rechecked->viewData('tickets')['checked_in']);
        $this->assertSame(1, $rechecked->viewData('dss')['totalCheckedInTickets']);
        foreach ($before as $table => $count) {
            $this->assertSame($count, DB::table($table)->count(), $table);
        }
    }

    public static function invalidPeriods(): array
    {
        return ['unknown preset' => [['period' => 'all'], 'period'],
            'missing from' => [['period' => 'custom', 'to' => '2026-10-31'], 'from'],
            'missing to' => [['period' => 'custom', 'from' => '2026-10-01'], 'to'],
            'reversed' => [['from' => '2026-10-31', 'to' => '2026-10-01'], 'to'],
            'invalid date' => [['from' => '2026-02-30', 'to' => '2026-10-01'], 'from'],
            'below supported date' => [['from' => '1899-12-31', 'to' => '2026-10-01'], 'from'],
            'above supported date' => [['from' => '2026-10-01', 'to' => '10000-01-01'], 'to']];
    }

    #[DataProvider('invalidPeriods')]
    public function test_invalid_periods_are_rejected(array $query, string $field): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->getJson(route('admin.dashboard', $query))->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public function test_dashboard_remains_admin_only(): void
    {
        $this->get('/admin')->assertRedirectToRoute('admin.login');
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }
}
