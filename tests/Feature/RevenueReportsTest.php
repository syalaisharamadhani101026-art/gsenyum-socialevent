<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\BanquetInquiry;
use App\Models\EventExpense;
use App\Models\EventSchedule;
use App\Models\EventScheduleCost;
use App\Models\JournalEntry;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Models\SocialEventAccountMapping;
use App\Models\User;
use App\Support\EventCompletion;
use App\Support\ExpensePosting;
use App\Support\RevenuePosting;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RevenueReportsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function fixture(): array
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-06 10:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        return ['admin' => $admin, 'mapping' => SocialEventAccountMapping::factory()->create(['updated_by' => $admin->id]),
            'schedule' => EventSchedule::factory()->published()->create(['date' => '2026-12-05', 'start_time' => '13:00', 'end_time' => '15:00']),
            'direct' => Account::factory()->create(['code' => '5-101', 'name' => 'Konsumsi Acara']),
            'operating' => Account::factory()->create(['code' => '6-101', 'name' => 'Promosi Acara', 'group' => Account::OPERATING_EXPENSE]),
            'bank' => Account::factory()->bank()->create(['code' => '1002'])];
    }

    private function income(array $context, int $amount = 300000, bool $recognize = true, int $tickets = 1, string $environment = 'production'): PaymentAttempt
    {
        $paidAt = CarbonImmutable::parse('2026-11-28 09:00:00', 'Asia/Jakarta');
        $reservation = Reservation::factory()->for($context['schedule'], 'schedule')->create(['status' => 'confirmed', 'paid_at' => $paidAt,
            'quantity' => $tickets, 'unit_price' => intdiv($amount, $tickets), 'total' => $amount]);
        ReservationTicket::factory()->for($reservation)->count($tickets)->sequence(fn ($sequence): array => ['position' => $sequence->index + 1])->create();
        $payment = PaymentAttempt::factory()->for($reservation)->operationalVerified()->create(['amount' => $amount, 'effective_paid_at' => $paidAt,
            'paid_at' => $paidAt, 'environment' => $environment]);
        app(RevenuePosting::class)->process($payment);
        if ($recognize && ! $context['schedule']->fresh()->completed_at) {
            app(EventCompletion::class)->confirm($context['schedule'], $context['schedule']->date->format('Y-m-d'), $context['admin']->id);
        }

        return $payment->fresh();
    }

    private function expense(array $context, int $amount = 600000, string $account = 'direct', bool $posted = true, ?int $estimate = null, string $date = '2026-12-05'): EventExpense
    {
        $cost = $estimate === null ? null : EventScheduleCost::factory()->for($context['schedule'], 'schedule')->create(['amount' => $estimate]);
        $posting = app(ExpensePosting::class);
        $expense = $posting->saveDraft(['event_schedule_id' => $context['schedule']->id, 'event_schedule_cost_id' => $cost?->id,
            'description' => 'Beban uji laporan', 'paid_on' => $date, 'amount' => $amount,
            'expense_account_id' => $context[$account]->id, 'funding_account_id' => $context['bank']->id], $context['admin']->id);
        if ($posted) {
            $posting->post($expense, $context['admin']->id);
        }

        return $expense->fresh();
    }

    public function test_november_payment_is_not_revenue_until_december_recognition_and_multiple_tickets_do_not_multiply_amount(): void
    {
        $context = $this->fixture();
        $payment = $this->income($context, recognize: false, tickets: 3);
        $this->assertSame('posted', $payment->advance_status);
        $this->get(route('admin.reports.revenue'))->assertOk()->assertViewHas('totals', ['recognized' => 0, 'count' => 0]);
        app(EventCompletion::class)->confirm($context['schedule'], '2026-12-05', $context['admin']->id);
        $journal = JournalEntry::where('kind', 'revenue')->sole();

        $this->get(route('admin.reports.revenue', ['from' => '2026-11-01', 'to' => '2026-11-30']))->assertOk()
            ->assertViewHas('totals', ['recognized' => 0, 'count' => 0])->assertSee('Belum ada pendapatan diakui');
        $this->get(route('admin.reports.revenue', ['from' => '2026-12-01', 'to' => '2026-12-31']))->assertOk()
            ->assertViewHas('totals', ['recognized' => 300000, 'count' => 1])->assertViewHas('revenues', fn ($items): bool => $items->sole()->recognized_amount === 300000)
            ->assertSee('05/12/2026')->assertSee($context['schedule']->title)->assertSee($payment->reservation->code)
            ->assertSee(route('admin.reports.revenue.show', ['journal' => $journal->id, 'from' => '2026-12-01', 'to' => '2026-12-31']));
        $this->get(route('admin.reports.profit-loss', ['to' => '2026-11-30']))->assertOk()->assertViewHas('totals', fn ($totals): bool => $totals['revenue'] === 0);
        $this->get(route('admin.reports.profit-loss', ['from' => '2026-12-01']))->assertOk()->assertViewHas('totals', fn ($totals): bool => $totals['revenue'] === 300000);
    }

    public function test_multi_step_statement_reconciles_million_revenue_and_grouped_expenses(): void
    {
        $context = $this->fixture();
        $this->income($context, 1000000);
        $this->expense($context, 600000);
        $this->expense($context, 100000, 'operating');

        $this->get(route('admin.reports.profit-loss'))->assertOk()->assertViewHas('complete', true)
            ->assertViewHas('totals', ['revenue' => 1000000, 'direct' => 600000, 'operating' => 100000, 'unmapped' => 0, 'gross_profit' => 400000, 'operating_profit' => 300000])
            ->assertSee('Pendapatan Tiket Social Event')->assertSee('Beban Langsung Acara')->assertSee('Laba Kotor Acara')->assertSee('Beban Operasional Acara')
            ->assertSee('Laba Operasional Social Event')->assertSee('5-101')->assertSee('6-101')->assertSee('Rp 400.000')->assertSee('Rp 300.000');
    }

    public function test_defense_demo_numbers_reconcile_across_revenue_journal_ledger_and_profit_reports(): void
    {
        $context = $this->fixture();
        $this->income($context, 1000000);
        $this->expense($context, 600000);
        $this->expense($context, 100000, 'operating');
        $filters = ['from' => '2026-12-05', 'to' => '2026-12-05', 'schedule_id' => $context['schedule']->id];

        $this->get(route('admin.reports.revenue', $filters))->assertOk()->assertViewHas('totals', ['recognized' => 1000000, 'count' => 1]);
        $this->get(route('admin.reports.journal', $filters))->assertOk()->assertViewHas('totals', ['debit' => 1700000, 'credit' => 1700000]);
        $this->get(route('admin.reports.ledger', [...$filters, 'account_id' => $context['mapping']->revenue_account_id]))->assertOk()
            ->assertViewHas('closing', -1000000)->assertViewHas('totals', ['debit' => 0, 'credit' => 1000000]);
        $this->get(route('admin.reports.ledger', [...$filters, 'account_id' => $context['mapping']->advance_account_id]))->assertOk()
            ->assertViewHas('opening', -1000000)->assertViewHas('closing', 0)->assertViewHas('totals', ['debit' => 1000000, 'credit' => 0]);
        foreach (['direct' => 600000, 'operating' => 100000] as $account => $amount) {
            $this->get(route('admin.reports.ledger', [...$filters, 'account_id' => $context[$account]->id]))->assertOk()
                ->assertViewHas('closing', $amount)->assertViewHas('totals', ['debit' => $amount, 'credit' => 0]);
        }
        $this->get(route('admin.reports.ledger', [...$filters, 'account_id' => $context['bank']->id]))->assertOk()->assertViewHas('closing', -700000);
        $this->get(route('admin.reports.profit-loss', $filters))->assertOk()
            ->assertViewHas('totals', ['revenue' => 1000000, 'direct' => 600000, 'operating' => 100000, 'unmapped' => 0, 'gross_profit' => 400000, 'operating_profit' => 300000]);
    }

    public function test_draft_estimates_and_changed_actual_source_do_not_replace_posted_journal_amount_or_date(): void
    {
        $context = $this->fixture();
        $this->expense($context, 900000, posted: false, estimate: 1000000);
        EventScheduleCost::factory()->for($context['schedule'], 'schedule')->create(['amount' => 9999999]);
        $posted = $this->expense($context, 600000, estimate: 900000);
        $posted->forceFill(['amount' => 123, 'paid_on' => '2026-11-30'])->save();

        $this->get(route('admin.reports.profit-loss', ['from' => '2026-12-05', 'to' => '2026-12-05']))->assertOk()
            ->assertViewHas('totals', fn ($totals): bool => $totals['direct'] === 600000 && $totals['operating_profit'] === -600000)
            ->assertDontSee('9.999.999');
        $this->get(route('admin.reports.profit-loss', ['to' => '2026-11-30']))->assertOk()->assertViewHas('totals', fn ($totals): bool => $totals['direct'] === 0);
    }

    public function test_sandbox_unknown_environment_and_unposted_recognition_are_excluded(): void
    {
        $context = $this->fixture();
        $sandbox = $this->income($context, environment: 'sandbox');
        $this->assertSame('excluded', $sandbox->revenue_status);
        $this->get(route('admin.reports.revenue'))->assertOk()->assertViewHas('totals', ['recognized' => 0, 'count' => 0]);
        $payment = $this->income($context);
        $payment->forceFill(['environment' => 'sandbox'])->save();
        $this->get(route('admin.reports.profit-loss'))->assertOk()->assertViewHas('totals', fn ($totals): bool => $totals['revenue'] === 0);
        $payment->forceFill(['environment' => 'unknown'])->save();
        $this->get(route('admin.reports.revenue'))->assertOk()->assertViewHas('totals', ['recognized' => 0, 'count' => 0]);
        $payment->forceFill(['environment' => 'production', 'revenue_status' => 'pending'])->save();
        $this->get(route('admin.reports.revenue'))->assertOk()->assertViewHas('totals', ['recognized' => 0, 'count' => 0]);
    }

    public function test_schedule_period_and_boundary_filters_are_shared_by_both_reports(): void
    {
        $context = $this->fixture();
        $this->income($context, 1000000);
        $this->expense($context, 600000);
        $this->expense($context, 99000, date: '2026-12-04');
        $other = [...$context, 'schedule' => EventSchedule::factory()->published()->create(['date' => '2026-12-04'])];
        $this->income($other, 700000);
        $this->expense($other, 400000, date: '2026-12-04');
        $filters = ['from' => '2026-12-05', 'to' => '2026-12-05', 'schedule_id' => $context['schedule']->id];

        $this->get(route('admin.reports.revenue', $filters))->assertOk()->assertViewHas('totals', ['recognized' => 1000000, 'count' => 1]);
        $this->get(route('admin.reports.profit-loss', $filters))->assertOk()
            ->assertViewHas('totals', fn ($totals): bool => $totals['revenue'] === 1000000 && $totals['direct'] === 600000 && $totals['gross_profit'] === 400000);
        $this->get(route('admin.reports.revenue', ['to' => '2026-12-04']))->assertOk()->assertViewHas('totals', ['recognized' => 700000, 'count' => 1]);
        $this->get(route('admin.reports.profit-loss', ['from' => '2026-12-06']))->assertOk()->assertViewHas('empty', true);
    }

    public function test_revenue_totals_cover_all_pages_and_keep_filters_in_links(): void
    {
        $context = $this->fixture();
        for ($index = 0; $index < 16; $index++) {
            $this->income($context, 100000)->reservation->update(['buyer_name' => 'Peserta Halaman']);
        }
        $filters = ['from' => '2026-12-01', 'to' => '2026-12-31', 'schedule_id' => $context['schedule']->id, 'q' => 'Peserta Halaman'];

        $this->get(route('admin.reports.revenue', $filters))->assertOk()->assertViewHas('totals', ['recognized' => 1600000, 'count' => 16])
            ->assertViewHas('revenues', fn ($items): bool => $items->count() === 15
                && str_contains($items->nextPageUrl(), 'schedule_id='.$context['schedule']->id)
                && str_contains($items->nextPageUrl(), 'q=Peserta'));
        $this->get(route('admin.reports.revenue', [...$filters, 'page' => 2]))->assertOk()->assertViewHas('totals', ['recognized' => 1600000, 'count' => 16])
            ->assertViewHas('revenues', fn ($items): bool => $items->count() === 1 && $items->first()->recognized_amount === 100000
                && $items->first()->id > JournalEntry::where('kind', 'revenue')->orderBy('entry_date')->orderBy('id')->skip(14)->first()->id);
        $this->get(route('admin.reports.profit-loss', [...$filters, 'page' => 2]))->assertOk()->assertViewHas('totals', fn ($totals): bool => $totals['revenue'] === 1600000);
    }

    public static function missingGroups(): array
    {
        return ['unknown group' => ['unmapped_expense'], 'empty group' => ['']];
    }

    #[DataProvider('missingGroups')]
    public function test_unmapped_posted_expense_is_shown_and_final_profit_is_withheld(string $group): void
    {
        $context = $this->fixture();
        $this->income($context, 1000000);
        $expense = $this->expense($context, 600000);
        $expense->journal->lines()->where('account_id', $context['direct']->id)->update(['account_group' => $group]);

        $this->get(route('admin.reports.profit-loss'))->assertOk()->assertViewHas('complete', false)
            ->assertViewHas('totals', ['revenue' => 1000000, 'direct' => 0, 'operating' => 0, 'unmapped' => 600000, 'gross_profit' => null, 'operating_profit' => null])
            ->assertSee('Pemetaan beban belum lengkap')->assertSee('5-101')->assertSee('Konsumsi Acara')->assertSee('Rp 600.000')->assertSee('Belum lengkap');
        $this->get(route('admin.reports.profit-loss', ['to' => '2026-11-30']))->assertOk()->assertViewHas('complete', true)
            ->assertViewHas('totals', fn ($totals): bool => $totals['unmapped'] === 0 && $totals['operating_profit'] === 0);
    }

    public function test_explicit_snapshot_group_is_used_for_old_new_and_inactive_accounts_not_code_prefix(): void
    {
        $context = $this->fixture();
        $equipment = Account::factory()->create(['code' => '5-102', 'name' => 'Perlengkapan Acara', 'group' => Account::DIRECT_EXPENSE]);
        $newOperating = Account::factory()->create(['code' => '5006', 'name' => 'Administrasi Acara', 'group' => Account::OPERATING_EXPENSE]);
        $this->expense([...$context, 'direct' => $equipment], 200000);
        $this->expense([...$context, 'operating' => $newOperating], 50000, 'operating');
        $context['direct']->update(['code' => '7777']);
        $this->expense($context, 100000);
        $equipment->update(['is_active' => false, 'name' => 'Nama Baru Perlengkapan']);

        $this->get(route('admin.reports.profit-loss'))->assertOk()->assertViewHas('totals', fn ($totals): bool => $totals['direct'] === 300000 && $totals['operating'] === 50000)
            ->assertSee('Perlengkapan Acara')->assertSee('5006')->assertSee('7777')->assertDontSee('Nama Baru Perlengkapan');
    }

    public function test_net_debit_credit_calculation_and_losses_are_signed_integers(): void
    {
        $context = $this->fixture();
        $this->income($context, 1000000);
        $reduction = $this->income($context, 100000);
        $journal = $reduction->journals()->where('kind', 'revenue')->sole();
        foreach ($journal->lines as $line) {
            $line->forceFill(['debit' => $line->credit, 'credit' => $line->debit])->save();
        }
        $this->expense($context, 1200000);
        $this->expense($context, 100000, 'operating');

        $this->get(route('admin.reports.revenue'))->assertOk()->assertViewHas('totals', ['recognized' => 900000, 'count' => 2]);
        $this->get(route('admin.reports.profit-loss'))->assertOk()
            ->assertViewHas('totals', ['revenue' => 900000, 'direct' => 1200000, 'operating' => 100000, 'unmapped' => 0, 'gross_profit' => -300000, 'operating_profit' => -400000])
            ->assertSee('Rp -400.000')->assertSee('Rugi operasional');
    }

    public function test_expense_credit_reduces_actual_expense_instead_of_being_ignored(): void
    {
        $context = $this->fixture();
        $this->income($context, 1000000);
        $this->expense($context, 600000);
        $credit = $this->expense($context, 100000);
        foreach ($credit->journal->lines as $line) {
            $line->forceFill(['debit' => $line->credit, 'credit' => $line->debit])->save();
        }

        $this->get(route('admin.reports.profit-loss'))->assertOk()
            ->assertViewHas('totals', ['revenue' => 1000000, 'direct' => 500000, 'operating' => 0, 'unmapped' => 0, 'gross_profit' => 500000, 'operating_profit' => 500000]);
    }

    public function test_empty_reports_show_zero_and_account_titles_are_escaped(): void
    {
        $context = $this->fixture();
        $this->get(route('admin.reports.revenue'))->assertOk()->assertViewHas('totals', ['recognized' => 0, 'count' => 0])->assertSee('Rp 0');
        $this->get(route('admin.reports.profit-loss'))->assertOk()->assertViewHas('empty', true)->assertViewHas('complete', true)
            ->assertViewHas('totals', ['revenue' => 0, 'direct' => 0, 'operating' => 0, 'unmapped' => 0, 'gross_profit' => 0, 'operating_profit' => 0])
            ->assertSee('Seluruh total')->assertSee('Rp 0');
        $context['direct']->update(['name' => '<script>alert(1)</script>']);
        $this->expense($context);

        $this->get(route('admin.reports.profit-loss'))->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_reports_are_admin_only_read_only_and_legacy_menu_urls_redirect(): void
    {
        $context = $this->fixture();
        $this->get('/admin')->assertOk()->assertSee(route('admin.reports.profit-loss'), false)->assertDontSee(route('admin.planned', 'laba-rugi'), false);
        $this->get('/admin/rencana/pendapatan')->assertRedirectToRoute('admin.reports.revenue');
        $this->get('/admin/rencana/laba-rugi')->assertRedirectToRoute('admin.reports.profit-loss');
        foreach (['revenue', 'profit-loss'] as $report) {
            $this->get(route('admin.reports.'.$report))->assertOk()->assertSee('Baca saja');
            $this->post(route('admin.reports.'.$report))->assertMethodNotAllowed();
        }
        $this->actingAs(User::factory()->create());
        foreach (['revenue', 'profit-loss'] as $report) {
            $this->get(route('admin.reports.'.$report))->assertForbidden();
        }
        $this->app['auth']->forgetGuards();
        $this->get(route('admin.reports.revenue'))->assertRedirectToRoute('admin.login');
        $this->get(route('admin.reports.profit-loss'))->assertRedirectToRoute('admin.login');
        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_date_schedule_and_page_filters_are_validated(): void
    {
        $this->fixture();
        foreach (['revenue', 'profit-loss'] as $report) {
            $this->getJson(route('admin.reports.'.$report, ['from' => 'bad-date', 'schedule_id' => 999999, 'page' => 0]))->assertUnprocessable()
                ->assertJsonValidationErrors(['from', 'schedule_id', 'page']);
            $this->getJson(route('admin.reports.'.$report, ['from' => '2026-12-06', 'to' => '2026-12-01']))->assertUnprocessable()->assertJsonValidationErrors('to');
        }

    }

    public function test_revenue_search_combines_name_code_schedule_and_period_without_duplicate_attempts_or_tickets(): void
    {
        $context = $this->fixture();
        $first = $this->income($context, 300000, tickets: 3);
        $first->reservation->update(['buyer_name' => 'Ayu Rahma']);
        PaymentAttempt::factory()->for($first->reservation)->create(['amount' => 300000]);
        $second = $this->income($context, 100000);
        $second->reservation->update(['buyer_name' => 'Budi Santosa']);
        $other = [...$context, 'schedule' => EventSchedule::factory()->published()->create(['date' => '2026-12-04'])];
        $this->income($other, 500000);
        $filters = ['from' => '2026-12-05', 'to' => '2026-12-05', 'schedule_id' => $context['schedule']->id];

        $this->get(route('admin.reports.revenue', [...$filters, 'q' => 'Ayu']))->assertOk()
            ->assertViewHas('totals', ['recognized' => 300000, 'count' => 1])
            ->assertSee($first->reservation->code)->assertDontSee($second->reservation->code);
        $this->get(route('admin.reports.revenue', [...$filters, 'q' => $second->reservation->code]))->assertOk()
            ->assertViewHas('totals', ['recognized' => 100000, 'count' => 1]);
        $this->get(route('admin.reports.revenue', [...$filters, 'q' => 'Tidak Cocok']))->assertOk()
            ->assertViewHas('totals', ['recognized' => 0, 'count' => 0])->assertSee('Pencarian tidak menemukan hasil.');
        $this->get(route('admin.reports.revenue', ['from' => '2026-12-05', 'to' => '2026-12-05']))->assertOk()
            ->assertViewHas('totals', ['recognized' => 400000, 'count' => 2]);
    }

    public function test_revenue_detail_shows_saved_payment_advance_recognition_and_three_ticket_holders(): void
    {
        $context = $this->fixture();
        $payment = $this->income($context, 300000, tickets: 3);
        $journal = $payment->journals()->where('kind', 'revenue')->sole();
        $advance = $payment->journals()->where('kind', 'advance')->sole();
        $filters = ['from' => '2026-12-01', 'to' => '2026-12-31', 'schedule_id' => $context['schedule']->id,
            'q' => $payment->reservation->code, 'page' => 2];
        $hasFilters = static function (string $url) use ($filters): bool {
            parse_str(parse_url($url, PHP_URL_QUERY) ?: '', $query);

            return $query == $filters;
        };
        $response = $this->get(route('admin.reports.revenue.show', ['journal' => $journal->id, ...$filters]))->assertOk()
            ->assertViewHas('returnUrl', $hasFilters)
            ->assertSee($journal->reference)->assertSee($advance->reference)
            ->assertSee('Rp 300.000')->assertSee('Tanggal pembayaran efektif')
            ->assertSee('Pemegang tiket reservasi')->assertSee('data-report-dialog="revenue-journal-'.$journal->id.'"', false)
            ->assertSee('data-report-dialog="revenue-journal-'.$advance->id.'"', false);
        foreach ($payment->reservation->tickets as $ticket) {
            $response->assertSee($ticket->holder_name)->assertSee($ticket->code);
        }
        foreach ($journal->lines as $line) {
            $response->assertSee($line->account_code)->assertSee($line->account_name);
        }
        $this->get(route('admin.journals.show', ['journal' => $journal->id, ...$filters, 'report' => 'revenue']))
            ->assertOk()->assertViewHas('returnUrl', $hasFilters);
        $this->get(route('admin.reports.revenue.show', $advance))->assertNotFound();
    }

    public function test_revenue_detail_and_embedded_modal_require_admin_and_get_does_not_post_accounting(): void
    {
        $context = $this->fixture();
        $payment = $this->income($context);
        $journal = $payment->journals()->where('kind', 'revenue')->sole();
        $before = ['entries' => JournalEntry::count(), 'lines' => $journal->lines()->count(),
            'status' => $payment->fresh()->revenue_status];
        $this->get(route('admin.reports.revenue'))->assertOk();
        $this->get(route('admin.reports.revenue.show', $journal))->assertOk();
        $this->assertSame($before, ['entries' => JournalEntry::count(), 'lines' => $journal->lines()->count(),
            'status' => $payment->fresh()->revenue_status]);
        $this->post(route('admin.reports.revenue.show', $journal))->assertMethodNotAllowed();

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.reports.revenue'))->assertForbidden();
        $this->get(route('admin.reports.revenue.show', $journal))->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->get(route('admin.reports.revenue'))->assertRedirectToRoute('admin.login');
        $this->get(route('admin.reports.revenue.show', $journal))->assertRedirectToRoute('admin.login');
    }

    public function test_revenue_report_keeps_valid_journal_visible_when_historical_reservation_relation_is_missing(): void
    {
        $context = $this->fixture();
        $payment = $this->income($context);
        $journal = $payment->journals()->where('kind', 'revenue')->sole();
        DB::statement('PRAGMA defer_foreign_keys=ON');
        DB::table('journal_entries')->where('id', $journal->id)->update(['reservation_id' => 999999]);
        $this->get(route('admin.reports.revenue'))->assertOk()
            ->assertViewHas('totals', ['recognized' => 300000, 'count' => 1])
            ->assertSee('Reservasi tidak tersedia')->assertSee($journal->reference);
        $this->get(route('admin.reports.revenue.show', $journal))->assertOk()
            ->assertSee('Sumber transaksi tidak lengkap')->assertSee($journal->reference);
    }

    public function test_deal_banquet_inquiry_and_sandbox_payment_do_not_create_ticket_revenue(): void
    {
        $context = $this->fixture();
        BanquetInquiry::create(['code' => 'INQ-B3-001', 'package_type' => 'wedding', 'package_name' => 'Wedding',
            'venue_name' => 'Ballroom', 'event_date' => '2026-12-05', 'pax' => 50, 'estimated_cost' => 10000000,
            'contact_name' => 'Pemohon Uji', 'contact_email' => 'uji@example.test',
            'contact_whatsapp' => '08123456789', 'status' => BanquetInquiry::STATUS_DEAL]);
        $this->income($context, environment: 'sandbox');
        $this->get(route('admin.reports.revenue'))->assertOk()
            ->assertViewHas('totals', ['recognized' => 0, 'count' => 0]);
    }

    public function test_revenue_date_boundaries_and_open_ended_inputs_use_journal_date(): void
    {
        $context = $this->fixture();
        $this->income($context);
        $this->get(route('admin.reports.revenue', ['from' => '2026-12-05', 'to' => '2026-12-05']))->assertOk()
            ->assertViewHas('totals', ['recognized' => 300000, 'count' => 1]);
        $this->get(route('admin.reports.revenue', ['from' => '', 'to' => '2026-12-05']))->assertOk()
            ->assertViewHas('totals', ['recognized' => 300000, 'count' => 1]);
        $this->get(route('admin.reports.revenue', ['from' => '2026-12-06', 'to' => '']))->assertOk()
            ->assertViewHas('totals', ['recognized' => 0, 'count' => 0]);
        $this->getJson(route('admin.reports.revenue', ['from' => '2026-12-06', 'to' => '2026-12-05', 'q' => ['Ayu']]))
            ->assertUnprocessable()->assertJsonValidationErrors(['to', 'q']);
    }
}
