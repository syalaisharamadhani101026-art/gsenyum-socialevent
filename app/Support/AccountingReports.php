<?php

namespace App\Support;

use App\Models\Account;
use App\Models\EventExpense;
use App\Models\EventSchedule;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountingReports
{
    public const PER_PAGE = 15;

    public const LEDGER_ACCOUNTS_PER_PAGE = 10;

    public const LEDGER_PREVIEW_LINES = 5;

    /** @param array{from?: string|null, to?: string|null, schedule_id?: int|string|null, page?: int|string|null} $filters */
    public function journal(array $filters): array
    {
        $totals = $this->lineTotals($this->lines($filters));
        $journals = $this->journals($filters)->with(['lines' => fn ($query) => $query->reorder()->orderByDesc('debit')->orderBy('position'), 'schedule', 'expense', 'reservation'])
            ->orderBy('entry_date')->orderBy('id')->paginate(self::PER_PAGE)->withQueryString()->appends($filters);

        return compact('journals', 'totals');
    }

    /** @param array{from?: string|null, to?: string|null, schedule_id?: int|string|null, account_id?: int|string|null, page?: int|string|null} $filters */
    public function ledger(array $filters): array
    {
        $accounts = Account::where('is_active', true)->orWhereHas('journalLines.journal', fn (Builder $query) => $this->posted($query))->orderBy('code')->get();
        $account = empty($filters['account_id']) ? null : $accounts->firstWhere('id', (int) $filters['account_id']);
        if (! empty($filters['account_id']) && ! $account) {
            throw ValidationException::withMessages(['account_id' => 'Akun nonaktif tanpa riwayat jurnal tidak tersedia untuk Buku Besar.']);
        }
        $opening = 0;
        $closing = 0;
        $pageOpening = 0;
        $totals = ['debit' => 0, 'credit' => 0];
        $lines = null;
        $accountSections = null;
        if ($account) {
            if (! empty($filters['from'])) {
                $prior = $this->lines(['schedule_id' => $filters['schedule_id'] ?? null])->where('account_id', $account->id)
                    ->whereHas('journal', fn (Builder $query) => $query->whereDate('entry_date', '<', $filters['from']));
                $priorTotals = $this->lineTotals($prior);
                $opening = $priorTotals['debit'] - $priorTotals['credit'];
            }
            $period = $this->lines($filters)->where('account_id', $account->id);
            $totals = $this->lineTotals(clone $period);
            $closing = $opening + $totals['debit'] - $totals['credit'];
            $lines = (clone $period)->with('journal.schedule')
                ->orderBy(JournalEntry::select('entry_date')->whereColumn('journal_entries.id', 'journal_lines.journal_entry_id'))
                ->orderBy('journal_entry_id')->orderBy('position')->orderBy('id')
                ->paginate(self::PER_PAGE)->withQueryString()->appends($filters);
            $pageOpening = $opening;
            if ($lines->currentPage() > 1 && ($first = $lines->first())) {
                $preceding = $this->beforeLine(clone $period, $first);
                $precedingTotals = $this->lineTotals($preceding);
                $pageOpening += $precedingTotals['debit'] - $precedingTotals['credit'];
            }
            $running = $pageOpening;
            foreach ($lines as $line) {
                $running += $line->debit - $line->credit;
                $line->setAttribute('running_balance', $running);
            }
        } else {
            $accountSections = $this->ledgerAccountSections($filters);
        }

        return compact('accounts', 'account', 'lines', 'totals', 'opening', 'closing', 'pageOpening', 'accountSections');
    }

    /** @param array{from?: string|null, to?: string|null, schedule_id?: int|string|null, page?: int|string|null} $filters */
    private function ledgerAccountSections(array $filters): LengthAwarePaginator
    {
        $period = $this->lines($filters)->select('account_id')
            ->selectRaw('SUM(debit) AS period_debit, SUM(credit) AS period_credit, COUNT(*) AS period_count')->groupBy('account_id');
        $prior = $this->lines(['schedule_id' => $filters['schedule_id'] ?? null]);
        if (! empty($filters['from'])) {
            $prior->whereHas('journal', fn (Builder $query) => $query->whereDate('entry_date', '<', $filters['from']));
        } else {
            $prior->whereRaw('1 = 0');
        }
        $prior->select('account_id')->selectRaw('SUM(debit) - SUM(credit) AS opening')->groupBy('account_id');
        $grammar = DB::connection()->getQueryGrammar();
        $sections = Account::query()
            ->leftJoinSub($period, 'ledger_period', 'ledger_period.account_id', '=', 'accounts.id')
            ->leftJoinSub($prior, 'ledger_prior', 'ledger_prior.account_id', '=', 'accounts.id')
            ->select('accounts.*')
            ->selectRaw('COALESCE('.$grammar->wrap('ledger_prior.opening').', 0) AS opening')
            ->selectRaw('COALESCE('.$grammar->wrap('ledger_period.period_debit').', 0) AS period_debit')
            ->selectRaw('COALESCE('.$grammar->wrap('ledger_period.period_credit').', 0) AS period_credit')
            ->selectRaw('COALESCE('.$grammar->wrap('ledger_period.period_count').', 0) AS period_count')
            ->where(function (Builder $query): void {
                $query->where('ledger_period.period_count', '>', 0)->orWhere('ledger_prior.opening', '!=', 0);
            })
            ->withCasts(['opening' => 'integer', 'period_debit' => 'integer', 'period_credit' => 'integer', 'period_count' => 'integer'])
            ->with(['journalLines' => function (HasMany $query) use ($filters): void {
                $query->whereHas('journal', fn (Builder $journal) => $this->journalFilters($journal, $filters))
                    ->with('journal.schedule')
                    ->orderBy(JournalEntry::select('entry_date')->whereColumn('journal_entries.id', 'journal_lines.journal_entry_id'))
                    ->orderBy('journal_entry_id')->orderBy('position')->orderBy('id')->limit(self::LEDGER_PREVIEW_LINES);
            }])
            ->orderBy('accounts.code')->orderBy('accounts.id')
            ->paginate(self::LEDGER_ACCOUNTS_PER_PAGE)->withQueryString()->appends($filters);
        foreach ($sections as $section) {
            $running = $section->opening;
            $section->setAttribute('closing', $running + $section->period_debit - $section->period_credit);
            foreach ($section->journalLines as $line) {
                $running += $line->debit - $line->credit;
                $line->setAttribute('running_balance', $running);
            }
        }

        return $sections;
    }

    /** @param array{from?: string|null, to?: string|null, schedule_id?: int|string|null, account_id?: int|string|null, group?: string|null, page?: int|string|null} $filters */
    public function expenses(array $filters): array
    {
        $query = $this->expenseQuery($filters);
        $totals = $this->expenseTotals(clone $query);
        $subtotals = [];
        foreach (Account::EXPENSE_GROUPS as $group) {
            if (! empty($filters['group']) && $filters['group'] !== $group) {
                continue;
            }
            $groupQuery = (clone $query)->whereHas('journal.lines', fn (Builder $query) => $query->where('account_group', $group)->where('debit', '>', 0));
            $subtotals[$group] = $this->expenseTotals($groupQuery);
        }
        $expenses = $query->with(['schedule', 'journal.lines'])->orderBy('paid_on')->orderBy('id')->paginate(self::PER_PAGE)->withQueryString()->appends($filters);
        foreach ($expenses as $expense) {
            $expense->setRelation('reportAccount', $expense->journal->lines->first(fn (JournalLine $line): bool => $line->debit > 0 && in_array($line->account_group, Account::EXPENSE_GROUPS, true)));
            $expense->setRelation('reportFundingAccount', $expense->journal->lines->first(fn (JournalLine $line): bool => $line->credit > 0 && $line->account_group === Account::CASH_BANK));
        }

        return compact('expenses', 'totals', 'subtotals');
    }

    private function expenseQuery(array $filters): Builder
    {
        $query = EventExpense::where('status', 'posted')->whereHas('journal', fn (Builder $query) => $this->posted($query))
            ->whereHas('journal.lines', function (Builder $query) use ($filters): void {
                $query->where('debit', '>', 0)->whereIn('account_group', Account::EXPENSE_GROUPS);
                if (! empty($filters['group'])) {
                    $query->where('account_group', $filters['group']);
                }
                if (! empty($filters['account_id'])) {
                    $query->where('account_id', $filters['account_id']);
                }
            });
        $this->period($query, 'paid_on', $filters);
        if (! empty($filters['schedule_id'])) {
            $query->where('event_schedule_id', $filters['schedule_id']);
        }

        return $query;
    }

    /** @param array{from: string, to: string} $filters */
    public function dashboard(array $filters): array
    {
        $profitLoss = $this->profitLoss($filters);
        $grammar = DB::connection()->getQueryGrammar();
        $revenueDate = 'DATE('.$grammar->wrap('journal_entries.entry_date').')';
        $expenseDate = 'DATE('.$grammar->wrap('journal_entries.entry_date').')';
        $revenueByDate = $this->revenueLines($filters)->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->toBase()->selectRaw($revenueDate.' AS date, SUM(credit) - SUM(debit) AS amount')
            ->groupByRaw($revenueDate)->orderBy('date')->get();
        $expensesByDate = $this->profitLossExpenseLines($filters)->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->toBase()->selectRaw($expenseDate.' AS date, SUM(debit) - SUM(credit) AS amount')
            ->groupByRaw($expenseDate)->orderBy('date')->get();

        return ['revenue' => (int) $profitLoss['totals']['revenue'],
            'expenses' => (int) $profitLoss['totals']['direct'] + (int) $profitLoss['totals']['operating'] + (int) $profitLoss['totals']['unmapped'],
            'operating_profit' => $profitLoss['totals']['operating_profit'], 'complete' => $profitLoss['complete'],
            'unmapped' => (int) $profitLoss['totals']['unmapped'], 'revenueByDate' => $revenueByDate, 'expensesByDate' => $expensesByDate];
    }

    /** @param array<int, int> $scheduleIds
     * @return array<int, array{revenue: int, expenses: int, unmapped: int, expense_lines: int, unmapped_lines: int}>
     */
    public function scheduleJournalTotals(array $scheduleIds): array
    {
        if ($scheduleIds === []) {
            return [];
        }

        $totals = [];
        $revenue = $this->revenueLines([])->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->whereIn('journal_entries.event_schedule_id', $scheduleIds)
            ->toBase()->selectRaw('journal_entries.event_schedule_id AS schedule_id, SUM(credit) - SUM(debit) AS amount')
            ->groupBy('journal_entries.event_schedule_id')->get();
        foreach ($revenue as $row) {
            $totals[(int) $row->schedule_id] = ['revenue' => (int) $row->amount, 'expenses' => 0, 'unmapped' => 0, 'expense_lines' => 0, 'unmapped_lines' => 0];
        }

        $expenses = $this->profitLossExpenseLines([])->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->whereIn('journal_entries.event_schedule_id', $scheduleIds)
            ->toBase()->selectRaw('journal_entries.event_schedule_id AS schedule_id, journal_lines.account_group AS account_group,
                SUM(debit) - SUM(credit) AS amount, COUNT(*) AS line_count')
            ->groupBy('journal_entries.event_schedule_id', 'journal_lines.account_group')->get();
        foreach ($expenses as $row) {
            $scheduleId = (int) $row->schedule_id;
            $totals[$scheduleId] ??= ['revenue' => 0, 'expenses' => 0, 'unmapped' => 0, 'expense_lines' => 0, 'unmapped_lines' => 0];
            $totals[$scheduleId]['expenses'] += (int) $row->amount;
            $totals[$scheduleId]['expense_lines'] += (int) $row->line_count;
            if (! in_array($row->account_group, Account::EXPENSE_GROUPS, true)) {
                $totals[$scheduleId]['unmapped'] += (int) $row->amount;
                $totals[$scheduleId]['unmapped_lines'] += (int) $row->line_count;
            }
        }

        return $totals;
    }

    /** @param array{from?: string|null, to?: string|null, schedule_id?: int|string|null, q?: string|null, page?: int|string|null} $filters */
    public function revenue(array $filters): array
    {
        $amounts = $this->lineTotals($this->revenueLines($filters));
        $revenues = $this->recognizedJournals($filters)->with(['reservation', 'payment'])
            ->withSum(['lines as recognized_credit' => fn (Builder $query) => $query->where('account_group', Account::EVENT_REVENUE)], 'credit')
            ->withSum(['lines as recognized_debit' => fn (Builder $query) => $query->where('account_group', Account::EVENT_REVENUE)], 'debit')
            ->orderBy('entry_date')->orderBy('id')->paginate(self::PER_PAGE)->withQueryString()->appends($filters);
        $schedules = EventSchedule::withAvailability()->with('master.eventCategory')
            ->whereIn('id', $revenues->getCollection()->pluck('event_schedule_id')->filter()->unique())
            ->get()->keyBy('id');
        $reportSchedules = $schedules->values();
        foreach ($revenues as $journal) {
            $journal->setAttribute('recognized_amount', (int) $journal->recognized_credit - (int) $journal->recognized_debit);
            $journal->setRelation('schedule', $schedules->get($journal->event_schedule_id));
        }
        $totals = ['recognized' => $amounts['credit'] - $amounts['debit'], 'count' => $revenues->total()];

        return compact('revenues', 'totals', 'reportSchedules');
    }

    public function revenueDetail(JournalEntry $journal): JournalEntry
    {
        $revenue = $this->recognizedJournals([])->whereKey($journal->id)->firstOrFail();
        $revenue->load(['reservation.tickets', 'payment', 'schedule.master.eventCategory',
            'lines', 'advanceJournal.lines']);
        $revenue->schedule?->loadAvailability();
        if ($revenue->reservation) {
            $revenue->reservation->setRelation('schedule', $revenue->schedule);
        }
        $revenue->setAttribute('recognized_amount', (int) $revenue->lines
            ->where('account_group', Account::EVENT_REVENUE)->sum('credit')
            - (int) $revenue->lines->where('account_group', Account::EVENT_REVENUE)->sum('debit'));

        return $revenue;
    }

    /** @param array{from?: string|null, to?: string|null, schedule_id?: int|string|null} $filters */
    public function profitLoss(array $filters): array
    {
        $revenueAccounts = $this->accountAmounts($this->revenueLines($filters), true);
        $expenseLines = $this->profitLossExpenseLines($filters);
        $expenseAccounts = $this->accountAmounts($expenseLines, false);
        $directAccounts = $expenseAccounts->where('account_group', Account::DIRECT_EXPENSE)->values();
        $operatingAccounts = $expenseAccounts->where('account_group', Account::OPERATING_EXPENSE)->values();
        $unmappedAccounts = $expenseAccounts->whereNotIn('account_group', Account::EXPENSE_GROUPS)->values();
        $complete = $unmappedAccounts->isEmpty();
        $revenue = $revenueAccounts->sum('amount');
        $direct = $directAccounts->sum('amount');
        $operating = $operatingAccounts->sum('amount');
        $totals = ['revenue' => $revenue, 'direct' => $direct, 'operating' => $operating, 'unmapped' => $unmappedAccounts->sum('amount'),
            'gross_profit' => $complete ? $revenue - $direct : null,
            'operating_profit' => $complete ? $revenue - $direct - $operating : null];
        $empty = $revenueAccounts->isEmpty() && $expenseAccounts->isEmpty();

        return compact('revenueAccounts', 'directAccounts', 'operatingAccounts', 'unmappedAccounts', 'complete', 'totals', 'empty');
    }

    private function profitLossExpenseLines(array $filters): Builder
    {
        return $this->lines($filters)->whereHas('journal', fn (Builder $query) => $query->where('kind', 'expense'))
            ->whereHas('journal.expense', fn (Builder $query) => $query->whereColumn('event_expenses.expense_account_id', 'journal_lines.account_id'));
    }

    private function recognizedJournals(array $filters): Builder
    {
        $query = $this->journals($filters)->where('kind', 'revenue')->whereNotNull('advance_journal_id')
            ->whereHas('advanceJournal', fn (Builder $query) => $query->where('kind', 'advance'))
            ->whereHas('payment', fn (Builder $query) => $query->where('revenue_status', 'posted'))
            ->whereHas('lines', fn (Builder $query) => $query->where('account_group', Account::EVENT_REVENUE));
        if (! empty($filters['q'])) {
            $term = trim($filters['q']);
            $query->whereHas('reservation', fn (Builder $query) => $query->where('code', 'like', '%'.$term.'%')
                ->orWhere('buyer_name', 'like', '%'.$term.'%'));
        }

        return $query;
    }

    private function revenueLines(array $filters): Builder
    {
        return JournalLine::where('account_group', Account::EVENT_REVENUE)
            ->whereIn('journal_entry_id', $this->recognizedJournals($filters)->select('id'));
    }

    /** @return Collection<int, array{account_id: int, account_code: string, account_name: string, account_group: string, amount: int}> */
    private function accountAmounts(Builder $query, bool $creditNormal): Collection
    {
        return $query->toBase()->select(['account_id', 'account_code', 'account_name', 'account_group'])
            ->selectRaw('COALESCE(SUM(debit), 0) AS total_debit, COALESCE(SUM(credit), 0) AS total_credit')
            ->groupBy('account_id', 'account_code', 'account_name', 'account_group')->orderBy('account_code')->orderBy('account_name')->orderBy('account_id')->orderBy('account_group')
            ->get()->map(fn (object $row): array => ['account_id' => (int) $row->account_id, 'account_code' => $row->account_code,
                'account_name' => $row->account_name, 'account_group' => $row->account_group,
                'amount' => $creditNormal ? (int) $row->total_credit - (int) $row->total_debit : (int) $row->total_debit - (int) $row->total_credit]);
    }

    private function journals(array $filters): Builder
    {
        return $this->journalFilters(JournalEntry::query(), $filters);
    }

    private function journalFilters(Builder $query, array $filters): Builder
    {
        $query = $this->posted($query);
        $this->period($query, 'entry_date', $filters);
        if (! empty($filters['schedule_id'])) {
            $query->where('event_schedule_id', $filters['schedule_id']);
        }

        return $query;
    }

    private function lines(array $filters): Builder
    {
        return JournalLine::whereHas('journal', fn (Builder $query) => $this->journalFilters($query, $filters));
    }

    private function posted(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->where(function (Builder $query): void {
                $query->where('kind', 'expense')->whereHas('expense', fn (Builder $query) => $query->where('status', 'posted'));
            })->orWhere(function (Builder $query): void {
                $query->whereIn('kind', ['advance', 'revenue'])->whereNotNull('reservation_id')
                    ->whereHas('payment', fn (Builder $query) => $query->where('environment', 'production'));
            });
            if (DB::connection()->getDriverName() === 'mysql' && DB::connection()->getDatabaseName() === 'senyumin_defense_demo') {
                $query->orWhere(fn (Builder $query) => $query->where('kind', 'demo_opening')
                    ->where('reference', 'OCT2026-OPENING-BANK')->whereNull('event_schedule_id')
                    ->whereNull('event_expense_id')->whereNull('payment_attempt_id')->whereNull('reservation_id'));
            }
        });
    }

    private function period(Builder $query, string $column, array $filters): void
    {
        if (! empty($filters['from'])) {
            $query->whereDate($column, '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate($column, '<=', $filters['to']);
        }
    }

    /** @return array{debit: int, credit: int} */
    private function lineTotals(Builder $query): array
    {
        $totals = $query->toBase()->selectRaw('COALESCE(SUM(debit), 0) AS total_debit, COALESCE(SUM(credit), 0) AS total_credit')->first();

        return ['debit' => (int) $totals->total_debit, 'credit' => (int) $totals->total_credit];
    }

    /** @return array{actual: int, estimate: int, count: int} */
    private function expenseTotals(Builder $query): array
    {
        $totals = $query->toBase()->selectRaw('COALESCE(SUM(amount), 0) AS actual, COALESCE(SUM(estimate_amount), 0) AS estimate, COUNT(*) AS expense_count')->first();

        return ['actual' => (int) $totals->actual, 'estimate' => (int) $totals->estimate, 'count' => (int) $totals->expense_count];
    }

    private function beforeLine(Builder $query, JournalLine $first): Builder
    {
        $date = $first->journal->getRawOriginal('entry_date');

        return $query->where(function (Builder $query) use ($first, $date): void {
            $query->whereHas('journal', fn (Builder $query) => $query->where('entry_date', '<', $date))
                ->orWhere(function (Builder $query) use ($first, $date): void {
                    $query->whereHas('journal', fn (Builder $query) => $query->where('entry_date', $date))->where('journal_entry_id', '<', $first->journal_entry_id);
                })->orWhere(function (Builder $query) use ($first): void {
                    $query->where('journal_entry_id', $first->journal_entry_id)->where(function (Builder $query) use ($first): void {
                        $query->where('position', '<', $first->position)->orWhere(function (Builder $query) use ($first): void {
                            $query->where('position', $first->position)->where('id', '<', $first->id);
                        });
                    });
                });
        });
    }
}
