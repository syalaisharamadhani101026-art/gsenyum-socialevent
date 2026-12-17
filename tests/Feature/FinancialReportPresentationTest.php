<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\EventExpense;
use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Models\SocialEventAccountMapping;
use App\Models\User;
use App\Support\EventCompletion;
use App\Support\ExpensePosting;
use App\Support\RevenuePosting;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FinancialReportPresentationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function context(): array
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-08 10:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        SocialEventAccountMapping::factory()->create(['updated_by' => $admin->id]);

        return ['admin' => $admin, 'bank' => Account::factory()->bank()->create(['name' => 'Bank']),
            'direct' => Account::factory()->create(['name' => 'Honor Trainer']),
            'october' => EventSchedule::factory()->published()->create(['date' => '2026-10-15']),
            'november' => EventSchedule::factory()->published()->create(['date' => '2026-11-06'])];
    }

    private function expense(array $context, EventSchedule $schedule, int $amount, string $date): EventExpense
    {
        $expense = app(ExpensePosting::class)->saveDraft(['event_schedule_id' => $schedule->id,
            'description' => 'Pembayaran honor trainer', 'paid_on' => $date, 'amount' => $amount,
            'expense_account_id' => $context['direct']->id, 'funding_account_id' => $context['bank']->id], $context['admin']->id);
        app(ExpensePosting::class)->post($expense, $context['admin']->id);

        return $expense->fresh();
    }

    private function income(EventSchedule $schedule, User $admin, int $amount, ?string $occurredOn = null): void
    {
        $paidAt = $schedule->date->subDay()->setTime(9, 0);
        $reservation = Reservation::factory()->for($schedule, 'schedule')->create(['quantity' => 3,
            'unit_price' => intdiv($amount, 3), 'total' => $amount, 'status' => 'confirmed', 'paid_at' => $paidAt]);
        ReservationTicket::factory()->for($reservation)->count(3)->sequence(fn ($sequence): array => ['position' => $sequence->index + 1])->create();
        $payment = PaymentAttempt::factory()->for($reservation)->operationalVerified()->create(['amount' => $amount, 'effective_paid_at' => $paidAt]);
        app(RevenuePosting::class)->process($payment);
        app(EventCompletion::class)->confirm($schedule, $occurredOn ?? $schedule->date->format('Y-m-d'), $admin->id);
    }

    private function scenario(): array
    {
        $context = $this->context();
        $this->expense($context, $context['october'], 90000, '2026-10-15');
        $this->expense($context, $context['november'], 85000, '2026-11-06');
        $this->income($context['october'], $context['admin'], 600000);
        $this->income($context['november'], $context['admin'], 300000);

        return $context;
    }

    public static function reportNames(): array
    {
        return ['journal' => ['journal'], 'ledger' => ['ledger'], 'expenses' => ['expenses'], 'revenue' => ['revenue'], 'profit-loss' => ['profit-loss']];
    }

    #[DataProvider('reportNames')]
    public function test_default_period_matches_inputs_heading_and_server_query(string $report): void
    {
        $context = $this->scenario();
        $query = $report === 'ledger' ? ['account_id' => $context['bank']->id] : [];
        $expected = match ($report) {
            'journal' => ['debit' => 685000, 'credit' => 685000],
            'ledger' => ['debit' => 0, 'credit' => 85000],
            'expenses' => ['actual' => 85000, 'estimate' => 0, 'count' => 1],
            'revenue' => ['recognized' => 300000, 'count' => 1],
            'profit-loss' => ['revenue' => 300000, 'direct' => 85000, 'operating' => 0, 'unmapped' => 0, 'gross_profit' => 215000, 'operating_profit' => 215000],
        };

        $this->get(route('admin.reports.'.$report, $query))->assertOk()
            ->assertViewHas('filters', fn ($filters): bool => $filters['from'] === '2026-11-01' && $filters['to'] === '2026-11-30')
            ->assertViewHas('totals', $expected)->assertSee('value="2026-11-01"', false)->assertSee('value="2026-11-30"', false)
            ->assertSee('01/11/2026 — 30/11/2026');
    }

    #[DataProvider('reportNames')]
    public function test_reset_restores_current_month_and_preserves_only_other_report_filters(string $report): void
    {
        $context = $this->scenario();
        $filters = ['from' => '2026-10-01', 'to' => '2026-10-31', 'schedule_id' => $context['october']->id, 'page' => 2];
        if ($report === 'ledger') {
            $filters['account_id'] = $context['bank']->id;
        }
        if ($report === 'expenses') {
            $filters['group'] = Account::DIRECT_EXPENSE;
        }
        $response = $this->get(route('admin.reports.'.$report, $filters))->assertOk()
            ->assertViewHas('filters', fn ($actual): bool => $actual['from'] === '2026-10-01' && $actual['to'] === '2026-10-31');
        $xpath = $this->document($response->getContent());
        $resetUrl = $xpath->query('//a[contains(@class,"report-reset")]')->item(0)->getAttribute('href');
        $this->assertStringNotContainsString('from=', $resetUrl);
        $this->assertStringNotContainsString('to=', $resetUrl);
        $this->assertStringNotContainsString('page=', $resetUrl);

        $this->get($resetUrl)->assertOk()
            ->assertViewHas('filters', fn ($actual): bool => $actual['from'] === '2026-11-01' && $actual['to'] === '2026-11-30'
                && (in_array($report, ['revenue', 'expenses'], true) ? ! isset($actual['schedule_id']) : (int) $actual['schedule_id'] === $context['october']->id)
                && ($report !== 'ledger' || (int) $actual['account_id'] === $context['bank']->id)
                && ($report !== 'expenses' || ! isset($actual['group'])));
    }

    #[DataProvider('reportNames')]
    public function test_month_boundary_uses_jakarta_even_when_utc_is_still_previous_month(string $report): void
    {
        $context = $this->context();
        $this->travelTo(CarbonImmutable::parse('2026-11-30 17:30:00', 'UTC'));
        $query = $report === 'ledger' ? ['account_id' => $context['bank']->id] : [];

        $this->get(route('admin.reports.'.$report, $query))->assertOk()
            ->assertViewHas('filters', fn ($filters): bool => $filters['from'] === '2026-12-01' && $filters['to'] === '2026-12-31')
            ->assertSee('01/12/2026 — 31/12/2026');
    }

    public function test_journal_columns_source_context_footer_and_debit_order_match_accounting_layout(): void
    {
        $context = $this->context();
        $expense = $this->expense($context, $context['october'], 850000, '2026-10-15');
        $journal = $expense->journal;
        $journal->lines()->where('debit', '>', 0)->update(['position' => 3]);
        $filters = ['from' => '2026-10-01', 'to' => '2026-10-31', 'schedule_id' => $context['october']->id];

        $response = $this->get(route('admin.reports.journal', $filters))->assertOk()->assertDontSee('report-summary', false);
        $xpath = $this->document($response->getContent());
        $headers = $xpath->query('//table[contains(@class,"journal-report-table")]/thead/tr/th');
        $this->assertSame(['Tanggal', 'No. Jurnal', 'Ref', 'Akun', 'Debit', 'Kredit'], array_map(fn ($node): string => trim($node->textContent), iterator_to_array($headers)));
        $this->assertSame(1, $xpath->query('//tfoot//*[@id="journal-debit-total"]')->length);
        $this->assertSame(1, $xpath->query('//tbody[contains(@class,"journal-group")]/tr[1]/td[contains(@class,"col-account") and not(contains(@class,"journal-credit-line"))]')->length);
        $sourceUrl = $xpath->query('//td[contains(@class,"col-ref")]/a')->item(0)->getAttribute('href');
        $this->assertSame(route('admin.expenses.show', ['expense' => $expense->id, ...$filters]).'#expense-journal', $sourceUrl);
        $journalUrl = $xpath->query('//td[contains(@class,"col-journal")]/a')->item(0)->getAttribute('href');
        $this->get($journalUrl)->assertOk()->assertSee(e(route('admin.reports.journal', $filters)), false);
    }

    public function test_default_dates_survive_pagination_and_ledger_carries_previous_page_balance(): void
    {
        $context = $this->context();
        $this->expense($context, $context['november'], 100, '2026-10-31');
        for ($index = 0; $index < 17; $index++) {
            $this->expense($context, $context['november'], 10, '2026-11-06');
        }
        $filters = ['account_id' => $context['direct']->id, 'schedule_id' => $context['november']->id];

        $response = $this->get(route('admin.reports.ledger', $filters))->assertOk()
            ->assertViewHas('opening', 100)->assertViewHas('closing', 270);
        $paginator = $response->viewData('lines');
        $this->assertStringContainsString('from=2026-11-01', $paginator->nextPageUrl());
        $this->assertStringContainsString('to=2026-11-30', $paginator->nextPageUrl());
        $this->get($paginator->nextPageUrl())->assertOk()->assertViewHas('pageOpening', 250)
            ->assertViewHas('totals', ['debit' => 170, 'credit' => 0])->assertViewHas('closing', 270)
            ->assertSee('Saldo dibawa dari halaman sebelumnya');
    }

    public function test_revenue_rows_keep_two_dates_from_same_master_separate_and_survive_empty_page(): void
    {
        $context = $this->context();
        $second = EventSchedule::factory()->for($context['october']->master, 'master')->published()->create(['date' => '2026-10-22']);
        $this->income($context['october'], $context['admin'], 600000);
        $this->income($second, $context['admin'], 300000, '2026-10-23');
        $filters = ['from' => '2026-10-01', 'to' => '2026-10-31', 'page' => 99];

        $this->get(route('admin.reports.revenue', $filters))->assertOk()
            ->assertViewHas('totals', ['recognized' => 900000, 'count' => 2])
            ->assertSee('Halaman ini tidak berisi transaksi.')->assertSee('Rp 900.000');
        $this->get(route('admin.reports.revenue', ['from' => '2026-10-01', 'to' => '2026-10-31']))->assertOk()
            ->assertViewHas('revenues', fn ($rows): bool => $rows->count() === 2
                && $rows->pluck('event_schedule_id')->map(fn ($id): int => (int) $id)->all() === [$context['october']->id, $second->id])
            ->assertSee('23/10/2026')->assertSee('Rp 600.000')->assertSee('Rp 300.000');
    }

    public function test_expense_report_uses_historical_funding_account_and_keeps_estimate_distinct(): void
    {
        $context = $this->context();
        $expense = $this->expense($context, $context['november'], 850000, '2026-11-06');
        $context['bank']->update(['name' => 'Bank berganti nama']);

        $this->get(route('admin.reports.expenses'))->assertOk()
            ->assertViewHas('expenses', fn ($rows): bool => $rows->first()->reportFundingAccount->account_name === 'Bank')
            ->assertSee('Sumber Dana')->assertDontSee('Beban tambahan tanpa estimasi')->assertDontSee('Bank berganti nama');
        $this->get(route('admin.expenses.show', $expense))->assertOk()->assertSee('Beban tambahan tanpa estimasi');
    }

    public static function journalOrigins(): array
    {
        return ['ledger' => ['ledger'], 'expense report' => ['expenses'], 'revenue report' => ['revenue']];
    }

    #[DataProvider('journalOrigins')]
    public function test_journal_detail_returns_to_original_report_with_its_filters(string $origin): void
    {
        $context = $this->context();
        $expense = $this->expense($context, $context['november'], 850000, '2026-11-06');
        $filters = ['from' => '2026-11-01', 'to' => '2026-11-30', 'schedule_id' => $context['november']->id, 'page' => 2];
        if ($origin === 'ledger') {
            $filters['account_id'] = $context['bank']->id;
        } elseif ($origin === 'expenses') {
            $filters['group'] = Account::DIRECT_EXPENSE;
        }

        $this->get(route('admin.journals.show', ['journal' => $expense->journal->id, ...$filters, 'report' => $origin]))
            ->assertOk()->assertViewHas('returnUrl', route('admin.reports.'.$origin, $filters));
    }

    public function test_unrecognized_journal_origin_cannot_link_to_external_destination(): void
    {
        $context = $this->context();
        $expense = $this->expense($context, $context['november'], 850000, '2026-11-06');

        $this->get(route('admin.journals.show', ['journal' => $expense->journal->id, 'report' => 'https://example.test']))
            ->assertOk()->assertViewHas('returnUrl', route('admin.reports.journal'));
    }

    private function document(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return new DOMXPath($document);
    }
}
