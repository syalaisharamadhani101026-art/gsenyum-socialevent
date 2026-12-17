<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\EventExpense;
use App\Models\EventSchedule;
use App\Models\EventScheduleCost;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\User;
use App\Support\ExpensePosting;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountingReportsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_demo_opening_does_not_enter_reports_outside_the_demo_database(): void
    {
        $context = $this->fixture();
        $journal = new JournalEntry;
        $journal->forceFill(['reference' => 'OCT2026-OPENING-BANK', 'kind' => 'demo_opening', 'event_schedule_id' => null,
            'entry_date' => '2026-09-29', 'description' => 'Fixture only', 'posted_by' => $context['admin']->id])->save();
        foreach ([[$context['bank'], 25000000, 0], [$context['direct'], 0, 25000000]] as $position => [$account, $debit, $credit]) {
            JournalLine::factory()->for($journal, 'journal')->create(['position' => $position + 1, 'account_id' => $account->id,
                'debit' => $debit, 'credit' => $credit]);
        }

        $this->get($this->url('journal'))->assertOk()->assertViewHas('totals', ['debit' => 0, 'credit' => 0]);
        $this->get($this->url('ledger', ['account_id' => $context['bank']->id, 'from' => '2026-10-01']))
            ->assertOk()->assertViewHas('opening', 0)->assertViewHas('closing', 0);
        $this->get($this->url('profit-loss'))->assertOk()->assertViewHas('totals', ['revenue' => 0, 'direct' => 0, 'operating' => 0,
            'unmapped' => 0, 'gross_profit' => 0, 'operating_profit' => 0]);
    }

    private function fixture(): array
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-07 10:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        return ['admin' => $admin, 'direct' => Account::factory()->create(['code' => '5-101', 'name' => 'Konsumsi Acara']),
            'bank' => Account::factory()->bank()->create(['code' => '1-102', 'name' => 'Bank']),
            'operating' => Account::factory()->create(['code' => '6-101', 'name' => 'Promosi Acara', 'group' => Account::OPERATING_EXPENSE]),
            'a' => EventSchedule::factory()->create(['title' => 'Jadwal Satu']), 'b' => EventSchedule::factory()->create(['title' => 'Jadwal Dua'])];
    }

    private function expense(array $context, string $schedule = 'a', int $amount = 850000, string $date = '2026-11-06', ?int $estimate = null, string $account = 'direct', bool $posted = true, string $description = 'Pembayaran konsumsi'): EventExpense
    {
        $cost = $estimate === null ? null : EventScheduleCost::factory()->for($context[$schedule], 'schedule')->create(['amount' => $estimate]);
        $expense = app(ExpensePosting::class)->saveDraft(['event_schedule_id' => $context[$schedule]->id, 'event_schedule_cost_id' => $cost?->id,
            'description' => $description, 'amount' => $amount, 'paid_on' => $date,
            'expense_account_id' => $context[$account]->id, 'funding_account_id' => $context['bank']->id], $context['admin']->id);
        if ($posted) {
            app(ExpensePosting::class)->post($expense, $context['admin']->id);
        }

        return $expense->fresh();
    }

    private function url(string $report, array $filters = []): string
    {
        return route('admin.reports.'.$report, $filters);
    }

    public function test_three_reports_reconcile_actual_850000_and_estimate_900000(): void
    {
        $context = $this->fixture();
        $expense = $this->expense($context, estimate: 900000);
        $filters = ['from' => '2026-11-01', 'to' => '2026-11-07', 'schedule_id' => $context['a']->id];
        $this->get($this->url('journal', $filters))->assertOk()->assertViewHas('totals', ['debit' => 850000, 'credit' => 850000])
            ->assertViewHas('journals', fn ($items): bool => $items->total() === 1 && $items->first()->lines->count() === 2)
            ->assertSee($expense->journal->reference)->assertSee('5-101')->assertSee('Konsumsi Acara')->assertSee('1-102')->assertSee('Bank')->assertSee('850.000')
            ->assertSee(e(route('admin.expenses.show', ['expense' => $expense->id, ...$filters]).'#expense-journal'), false);
        $this->get($this->url('expenses', $filters))->assertOk()->assertViewHas('totals', ['actual' => 850000, 'estimate' => 900000, 'count' => 1])
            ->assertDontSee('900.000')->assertSee('850.000')->assertSee($expense->reference);
        $this->get(route('admin.expenses.show', $expense))->assertOk()->assertSee('900.000')->assertSee($expense->journal->reference);
        $this->get($this->url('ledger', [...$filters, 'account_id' => $context['direct']->id]))->assertOk()
            ->assertViewHas('opening', 0)->assertViewHas('closing', 850000)->assertViewHas('totals', ['debit' => 850000, 'credit' => 0])
            ->assertViewHas('lines', fn ($lines): bool => $lines->first()->running_balance === 850000)->assertSee('Debit');
        $this->get($this->url('ledger', [...$filters, 'account_id' => $context['bank']->id]))->assertOk()
            ->assertViewHas('closing', -850000)->assertViewHas('totals', ['debit' => 0, 'credit' => 850000])->assertSee('Kredit');
        $this->assertSame(900000, $expense->estimate->amount);
    }

    public function test_schedule_period_and_draft_filters_isolate_mutations_and_opening_balances(): void
    {
        $context = $this->fixture();
        $this->expense($context, amount: 200000, date: '2026-10-31');
        $included = $this->expense($context);
        $other = $this->expense($context, 'b', 700000);
        $this->expense($context, 'b', 50000, '2026-10-31');
        $later = $this->expense($context, amount: 99000, date: '2026-11-07');
        $draft = $this->expense($context, amount: 90000, posted: false);
        $filters = ['from' => '2026-11-01', 'to' => '2026-11-06', 'schedule_id' => $context['a']->id];
        $this->get($this->url('journal', $filters))->assertOk()->assertViewHas('totals', ['debit' => 850000, 'credit' => 850000])
            ->assertSee($included->reference)->assertDontSee($other->reference)->assertDontSee($later->reference)->assertDontSee($draft->reference);
        $this->get($this->url('expenses', $filters))->assertOk()->assertViewHas('totals', ['actual' => 850000, 'estimate' => 0, 'count' => 1]);
        $this->get($this->url('ledger', [...$filters, 'account_id' => $context['direct']->id]))->assertOk()->assertViewHas('opening', 200000)->assertViewHas('closing', 1050000)
            ->assertViewHas('totals', ['debit' => 850000, 'credit' => 0]);
        $this->get($this->url('ledger', [...$filters, 'account_id' => $context['bank']->id]))->assertOk()->assertViewHas('opening', -200000)->assertViewHas('closing', -1050000);
        unset($filters['schedule_id']);
        $this->get($this->url('journal', $filters))->assertOk()->assertViewHas('totals', ['debit' => 1550000, 'credit' => 1550000]);
        $this->get($this->url('ledger', [...$filters, 'account_id' => $context['bank']->id]))->assertOk()->assertViewHas('opening', -250000)->assertViewHas('closing', -1800000);
    }

    public function test_journal_and_ledger_use_journal_date_while_expense_report_uses_paid_date(): void
    {
        $context = $this->fixture();
        $expense = $this->expense($context);
        $expense->journal->forceFill(['entry_date' => '2026-11-01'])->save();
        $filters = ['from' => '2026-11-06', 'to' => '2026-11-06'];
        $this->get($this->url('journal', $filters))->assertOk()->assertViewHas('totals', ['debit' => 0, 'credit' => 0]);
        $this->get($this->url('expenses', $filters))->assertOk()->assertViewHas('totals', ['actual' => 850000, 'estimate' => 0, 'count' => 1]);
        $this->get($this->url('ledger', [...$filters, 'account_id' => $context['direct']->id]))->assertOk()->assertViewHas('opening', 850000)->assertViewHas('closing', 850000)
            ->assertViewHas('totals', ['debit' => 0, 'credit' => 0]);
        $this->get($this->url('journal', ['from' => '2026-11-01', 'to' => '2026-11-01']))->assertOk()->assertViewHas('totals', ['debit' => 850000, 'credit' => 850000]);
    }

    public function test_open_ended_periods_and_inclusive_date_boundaries(): void
    {
        $context = $this->fixture();
        $this->expense($context, amount: 200000, date: '2026-10-31');
        $this->expense($context);
        $this->get($this->url('ledger', ['account_id' => $context['direct']->id, 'to' => '2026-11-06']))->assertOk()
            ->assertViewHas('opening', 0)->assertViewHas('closing', 1050000)->assertViewHas('totals', ['debit' => 1050000, 'credit' => 0]);
        $this->get($this->url('ledger', ['account_id' => $context['direct']->id, 'from' => '2026-11-06']))->assertOk()
            ->assertViewHas('opening', 200000)->assertViewHas('closing', 1050000)->assertViewHas('totals', ['debit' => 850000, 'credit' => 0]);
        $this->get($this->url('expenses', ['to' => '2026-10-31']))->assertOk()->assertViewHas('totals', ['actual' => 200000, 'estimate' => 0, 'count' => 1]);
    }

    public function test_empty_results_are_clear_and_opening_balance_is_preserved_without_period_mutations(): void
    {
        $context = $this->fixture();
        $this->expense($context);
        $filters = ['from' => '2027-01-01', 'to' => '2027-01-31'];
        $this->get($this->url('journal', $filters))->assertOk()->assertSee('Belum ada jurnal yang sesuai')->assertViewHas('totals', ['debit' => 0, 'credit' => 0]);
        $this->get($this->url('expenses', $filters))->assertOk()->assertSee('Belum ada beban Diposting yang sesuai')->assertViewHas('totals', ['actual' => 0, 'estimate' => 0, 'count' => 0]);
        $this->get($this->url('ledger', [...$filters, 'account_id' => $context['bank']->id]))->assertOk()->assertSee('Tidak ada mutasi pada periode ini')
            ->assertViewHas('opening', -850000)->assertViewHas('closing', -850000)->assertViewHas('totals', ['debit' => 0, 'credit' => 0]);
        $this->get($this->url('ledger'))->assertOk()->assertSee('Semua Akun')
            ->assertViewHas('accountSections', fn ($sections): bool => $sections->total() === 2);
        $this->get($this->url('ledger', ['account_id' => $context['operating']->id]))->assertOk()->assertViewHas('closing', 0)->assertViewHas('opening', 0);
    }

    public function test_inactive_accounts_with_history_remain_selectable_and_historical_account_names_are_used(): void
    {
        $context = $this->fixture();
        $this->expense($context);
        $context['direct']->update(['name' => 'Nama Akun Baru', 'is_active' => false]);
        $unused = Account::factory()->create(['is_active' => false, 'name' => 'Tanpa Riwayat']);
        $this->get($this->url('ledger'))->assertOk()->assertSee('Nama Akun Baru (Nonaktif)')->assertDontSee('Tanpa Riwayat');
        $this->get($this->url('ledger', ['account_id' => $context['direct']->id]))->assertOk()->assertSee('Nama Akun Baru')->assertSee('Konsumsi Acara')->assertViewHas('closing', 850000);
        $this->get($this->url('journal'))->assertOk()->assertSee('Konsumsi Acara')->assertDontSee('Nama Akun Baru');
        $this->get($this->url('expenses'))->assertOk()->assertSee('Konsumsi Acara')->assertSee('Nama Akun Baru (Nonaktif)');
        $this->get($this->url('ledger', ['account_id' => $unused->id]))->assertSessionHasErrors('account_id');
    }

    public function test_expense_groups_subtotals_and_extra_costs_keep_actual_and_estimate_separate(): void
    {
        $context = $this->fixture();
        $direct = $this->expense($context, estimate: 900000);
        $extra = $this->expense($context, amount: 125000, account: 'operating');
        $draft = $this->expense($context, amount: 999000, account: 'operating', posted: false);
        $this->get($this->url('expenses'))->assertOk()->assertViewHas('totals', ['actual' => 975000, 'estimate' => 900000, 'count' => 2])
            ->assertViewHas('subtotals', fn ($groups): bool => $groups[Account::DIRECT_EXPENSE]['actual'] === 850000 && $groups[Account::OPERATING_EXPENSE]['actual'] === 125000)
            ->assertSee($extra->reference)->assertDontSee($draft->reference);
        $this->get(route('admin.expenses.show', $extra))->assertOk()->assertSee('Beban tambahan tanpa estimasi');
        $this->get($this->url('expenses', ['group' => Account::OPERATING_EXPENSE]))->assertOk()->assertViewHas('totals', ['actual' => 125000, 'estimate' => 0, 'count' => 1])
            ->assertViewHas('subtotals', fn ($groups): bool => array_keys($groups) === [Account::OPERATING_EXPENSE])->assertDontSee($direct->reference);
        $this->get($this->url('expenses', ['group' => Account::DIRECT_EXPENSE]))->assertOk()->assertViewHas('totals', ['actual' => 850000, 'estimate' => 900000, 'count' => 1]);
    }

    public function test_journal_pagination_keeps_pairs_together_and_totals_all_filtered_journals(): void
    {
        $context = $this->fixture();
        $ids = [];
        for ($index = 0; $index < 17; $index++) {
            $ids[] = $this->expense($context, amount: 100)->journal->id;
        }
        $this->expense($context, 'b', 999);
        $filters = ['schedule_id' => $context['a']->id, 'from' => '2026-11-06', 'to' => '2026-11-06'];
        $this->get($this->url('journal', $filters))->assertOk()->assertViewHas('totals', ['debit' => 1700, 'credit' => 1700])
            ->assertViewHas('journals', fn ($items): bool => $items->total() === 17 && $items->count() === 15 && $items->first()->id === $ids[0] && str_contains($items->nextPageUrl(), 'schedule_id='));
        $this->get($this->url('journal', [...$filters, 'page' => 2]))->assertOk()->assertViewHas('totals', ['debit' => 1700, 'credit' => 1700])
            ->assertViewHas('journals', fn ($items): bool => $items->count() === 2 && $items->first()->id === $ids[15] && $items->first()->lines->count() === 2)->assertSee('rowspan="2"', false);
    }

    public function test_ledger_pagination_carries_forward_all_previous_page_mutations(): void
    {
        $context = $this->fixture();
        $this->expense($context, amount: 100, date: '2026-10-31');
        for ($index = 0; $index < 20; $index++) {
            $this->expense($context, amount: 10);
        }
        $this->expense($context, 'b', 999);
        $this->expense($context, amount: 999, posted: false);
        $filters = ['schedule_id' => $context['a']->id, 'account_id' => $context['direct']->id, 'from' => '2026-11-01', 'to' => '2026-11-06'];
        $this->get($this->url('ledger', $filters))->assertOk()->assertViewHas('opening', 100)->assertViewHas('closing', 300)
            ->assertViewHas('totals', ['debit' => 200, 'credit' => 0])->assertViewHas('pageOpening', 100)
            ->assertViewHas('lines', fn ($lines): bool => $lines->count() === 15 && $lines->first()->running_balance === 110 && $lines->last()->running_balance === 250);
        $this->get($this->url('ledger', [...$filters, 'page' => 2]))->assertOk()->assertViewHas('opening', 100)->assertViewHas('closing', 300)->assertViewHas('pageOpening', 250)
            ->assertViewHas('lines', fn ($lines): bool => $lines->count() === 5 && $lines->first()->running_balance === 260 && $lines->last()->running_balance === 300)
            ->assertSee('Saldo dibawa dari halaman sebelumnya');
    }

    public function test_running_balance_orders_by_journal_date_before_id(): void
    {
        $context = $this->fixture();
        $last = $this->expense($context, amount: 10, date: '2026-11-06');
        $first = $this->expense($context, amount: 20, date: '2026-11-02');
        $middle = $this->expense($context, amount: 30, date: '2026-11-05');
        $this->get($this->url('ledger', ['account_id' => $context['direct']->id]))->assertOk()
            ->assertViewHas('lines', fn ($lines): bool => $lines->pluck('journal_entry_id')->all() === [$first->journal->id, $middle->journal->id, $last->journal->id]
                && $lines->pluck('running_balance')->all() === [20, 50, 60]);
    }

    public function test_expense_totals_and_group_subtotals_cover_all_pages(): void
    {
        $context = $this->fixture();
        for ($index = 0; $index < 17; $index++) {
            $this->expense($context, amount: 10, estimate: 11);
        }
        $this->expense($context, 'b', 999);
        $this->get($this->url('expenses', ['schedule_id' => $context['a']->id, 'page' => 2]))->assertOk()
            ->assertViewHas('expenses', fn ($items): bool => $items->total() === 17 && $items->count() === 2)
            ->assertViewHas('totals', ['actual' => 170, 'estimate' => 187, 'count' => 17])
            ->assertViewHas('subtotals', fn ($groups): bool => $groups[Account::DIRECT_EXPENSE] === ['actual' => 170, 'estimate' => 187, 'count' => 17]);
    }

    public function test_drafts_with_legacy_journal_records_and_posted_rows_without_journal_are_excluded(): void
    {
        $context = $this->fixture();
        $draft = $this->expense($context, posted: false);
        $journal = JournalEntry::factory()->create(['event_expense_id' => $draft->id, 'event_schedule_id' => $context['a']->id, 'posted_by' => $context['admin']->id]);
        JournalLine::factory()->create(['journal_entry_id' => $journal->id, 'account_id' => $context['direct']->id]);
        $unlinked = $this->expense($context, amount: 900, posted: false);
        $unlinked->forceFill(['status' => 'posted'])->save();
        $this->get($this->url('journal'))->assertOk()->assertViewHas('totals', ['debit' => 0, 'credit' => 0]);
        $this->get($this->url('expenses'))->assertOk()->assertViewHas('totals', ['actual' => 0, 'estimate' => 0, 'count' => 0]);
        $this->get($this->url('ledger', ['account_id' => $context['direct']->id]))->assertOk()->assertViewHas('closing', 0);
    }

    public static function invalidFilters(): array
    {
        return ['bad date' => ['journal', ['from' => 'not-date'], 'from'], 'reversed' => ['journal', ['from' => '2026-11-07', 'to' => '2026-11-01'], 'to'],
            'invalid day' => ['expenses', ['to' => '2026-02-31'], 'to'], 'schedule missing' => ['expenses', ['schedule_id' => 999999], 'schedule_id'],
            'cash group' => ['expenses', ['group' => Account::CASH_BANK], 'group'], 'account missing' => ['ledger', ['account_id' => 999999], 'account_id'],
            'array account' => ['ledger', ['account_id' => [1]], 'account_id'], 'negative page' => ['journal', ['page' => 0], 'page']];
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_report_filters_are_rejected(string $report, array $filters, string $field): void
    {
        $this->fixture();
        $this->get($this->url($report, $filters))->assertSessionHasErrors($field);
    }

    public function test_reports_require_admin_and_provide_only_read_routes(): void
    {
        foreach (['journal', 'ledger', 'expenses'] as $report) {
            $this->get($this->url($report))->assertRedirectToRoute('admin.login');
        }
        $this->actingAs(User::factory()->create());
        foreach (['journal', 'ledger', 'expenses'] as $report) {
            $this->get($this->url($report))->assertForbidden();
        }
        $context = $this->fixture();
        $expense = $this->expense($context);
        $before = $expense->getRawOriginal();
        foreach (['journal', 'ledger', 'expenses'] as $report) {
            $this->get($this->url($report, ['account_id' => $context['direct']->id]))->assertOk();
            $this->post($this->url($report))->assertStatus(405);
        }
        $this->assertSame($before, $expense->fresh()->getRawOriginal());
        $this->assertDatabaseCount('event_expenses', 1);
        $this->assertDatabaseCount('journal_entries', 1);
        $this->assertDatabaseCount('journal_lines', 2);
        $this->get('/admin/rencana/pendapatan')->assertRedirectToRoute('admin.reports.revenue');
        $this->get('/admin/rencana/laba-rugi')->assertRedirectToRoute('admin.reports.profit-loss');
    }

    public function test_reports_escape_schedule_account_and_description_text(): void
    {
        $context = $this->fixture();
        $payload = '<script>alert("report")</script>';
        $context['a']->update(['title' => $payload]);
        $context['direct']->update(['name' => $payload]);
        $this->expense($context, description: $payload);
        foreach (['journal', 'ledger', 'expenses'] as $report) {
            $this->get($this->url($report, ['account_id' => $context['direct']->id]))->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee($payload, false);
        }
    }
}
