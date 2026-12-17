<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AccountingReportRequest;
use App\Models\Account;
use App\Models\EventSchedule;
use App\Models\JournalEntry;
use App\Support\AccountingReports;
use App\Support\AdminNavigation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountingReportController extends Controller
{
    public function journal(AccountingReportRequest $request, AccountingReports $reports): View
    {
        $filters = $request->validated();
        $data = DB::transaction(fn (): array => $reports->journal($filters));

        return view('admin.reports.journal', [...$this->shared($filters, 'jurnal-umum'), ...$data]);
    }

    public function ledger(AccountingReportRequest $request, AccountingReports $reports): View
    {
        $filters = $request->validated();
        $data = DB::transaction(fn (): array => $reports->ledger($filters));

        return view('admin.reports.ledger', [...$this->shared($filters, 'buku-besar'), ...$data]);
    }

    public function expenses(AccountingReportRequest $request, AccountingReports $reports): View
    {
        $filters = $request->validated();
        $data = DB::transaction(fn (): array => $reports->expenses($filters));
        $accounts = Account::query()->where(function (Builder $query): void {
            $query->whereIn('group', Account::EXPENSE_GROUPS)
                ->orWhereHas('expenseEntries', fn (Builder $expenses): Builder => $expenses->where('status', 'posted'));
        })->orderBy('code')->orderBy('id')->get(['id', 'code', 'name', 'is_active']);
        $reportContext = ['report' => 'expenses'];
        foreach (['schedule_id', 'account_id', 'from', 'to', 'page', 'group'] as $key) {
            if (! empty($filters[$key])) {
                $reportContext['report_'.$key] = $filters[$key];
            }
        }

        return view('admin.reports.expenses', [...$this->shared($filters, 'laporan-beban'), ...$data,
            'expenseAccounts' => $accounts, 'reportContext' => $reportContext]);
    }

    public function revenue(AccountingReportRequest $request, AccountingReports $reports): View
    {
        $filters = $request->validated();
        $data = DB::transaction(fn (): array => $reports->revenue($filters));

        return view('admin.reports.revenue', [...$this->shared($filters, 'pendapatan'), ...$data]);
    }

    public function revenueShow(AccountingReportRequest $request, JournalEntry $journal, AccountingReports $reports): View
    {
        $filters = $request->validated();
        $revenue = $reports->revenueDetail($journal);

        return view('admin.reports.revenue-show', [
            ...$this->shared($filters, 'pendapatan'),
            'revenue' => $revenue,
            'returnUrl' => route('admin.reports.revenue', array_filter(
                $filters, fn (mixed $value): bool => $value !== null && $value !== ''
            )),
        ]);
    }

    public function profitLoss(AccountingReportRequest $request, AccountingReports $reports): View
    {
        $filters = $request->validated();
        $data = DB::transaction(fn (): array => $reports->profitLoss($filters));

        return view('admin.reports.profit-loss', [...$this->shared($filters, 'laba-rugi'), ...$data]);
    }

    private function shared(array $filters, string $module): array
    {
        $schedules = EventSchedule::orderByDesc('date')->orderBy('id')->get(['id', 'title', 'date']);

        return ['groups' => AdminNavigation::groups(), 'module' => $module, 'filters' => $filters,
            'schedules' => $schedules, 'selectedSchedule' => $schedules->firstWhere('id', (int) ($filters['schedule_id'] ?? 0))];
    }
}
