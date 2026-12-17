<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EventExpenseRequest;
use App\Models\Account;
use App\Models\EventExpense;
use App\Models\EventSchedule;
use App\Models\JournalLine;
use App\Support\AdminNavigation;
use App\Support\ExpensePosting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'schedule_id' => ['nullable', 'integer', 'exists:event_schedules,id'],
            'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), ['after_or_equal:from'])],
            'status' => ['nullable', Rule::in(['draft', 'posted'])],
        ], ['after_or_equal' => 'Akhir periode harus sama atau setelah awal periode.']);
        $query = EventExpense::with(['schedule', 'expenseAccount', 'fundingAccount']);
        if (! empty($filters['schedule_id'])) {
            $query->where('event_schedule_id', $filters['schedule_id']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['from'])) {
            $query->whereDate('paid_on', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('paid_on', '<=', $filters['to']);
        }

        return view('admin.expenses.index', ['groups' => AdminNavigation::groups(), 'module' => 'beban-acara',
            'expenses' => $query->orderByDesc('paid_on')->orderByDesc('id')->paginate(15)->withQueryString(),
            'schedules' => EventSchedule::orderByDesc('date')->orderBy('id')->get(), 'filters' => $filters]);
    }

    public function create(Request $request): View
    {
        $data = $request->validate(['schedule_id' => ['nullable', 'integer', 'exists:event_schedules,id'], 'estimate_id' => ['nullable', 'integer']]);
        $reportContext = $this->reportContext($request);
        $selectedId = old('event_schedule_id', $data['schedule_id'] ?? $reportContext['report_schedule_id'] ?? null);
        $selected = is_scalar($selectedId) ? EventSchedule::with('costs.expense')->find($selectedId) : null;

        return $this->form(new EventExpense, $selected, $data['estimate_id'] ?? null, $reportContext);
    }

    public function store(EventExpenseRequest $request, ExpensePosting $posting): RedirectResponse
    {
        $expense = $posting->saveDraft($request->validated(), $request->user()->id);

        return to_route('admin.expenses.show', ['expense' => $expense, ...$this->reportContext($request)])
            ->with('status', 'Realisasi disimpan sebagai Draf. Belum ada jurnal yang dibuat.');
    }

    public function edit(Request $request, EventExpense $expense): View|RedirectResponse
    {
        $reportContext = $this->reportContext($request);
        if ($expense->status === 'posted') {
            return to_route('admin.expenses.show', ['expense' => $expense, ...$reportContext])
                ->with('status', 'Beban yang sudah diposting bersifat baca saja.');
        }

        return $this->form($expense, $expense->schedule()->with('costs.expense')->firstOrFail(), $expense->event_schedule_cost_id, $reportContext);
    }

    public function update(EventExpenseRequest $request, EventExpense $expense, ExpensePosting $posting): RedirectResponse
    {
        $posting->saveDraft($request->validated(), $request->user()->id, $expense);

        return to_route('admin.expenses.show', ['expense' => $expense, ...$this->reportContext($request)])
            ->with('status', 'Draf realisasi berhasil diperbarui.');
    }

    public function show(Request $request, EventExpense $expense): View
    {
        $reportContext = $this->reportContext($request);
        $expense->load(['schedule', 'expenseAccount', 'fundingAccount', 'postedBy', 'journal.lines']);
        $expenseLine = $expense->journal?->lines->first(fn (JournalLine $line): bool => $line->debit > 0 && in_array($line->account_group, Account::EXPENSE_GROUPS, true));
        $fundingLine = $expense->journal?->lines->first(fn (JournalLine $line): bool => $line->credit > 0 && $line->account_group === Account::CASH_BANK);

        return view('admin.expenses.show', ['groups' => AdminNavigation::groups(), 'module' => 'beban-acara',
            'expense' => $expense, 'expenseLine' => $expenseLine, 'fundingLine' => $fundingLine,
            'reportContext' => $reportContext, 'reportFilters' => $this->reportFilters($reportContext),
            'returnUrl' => $this->returnUrl($reportContext)]);
    }

    public function post(Request $request, EventExpense $expense, ExpensePosting $posting): RedirectResponse
    {
        $request->validate(['confirm_paid' => ['accepted']], ['confirm_paid.accepted' => 'Konfirmasikan bahwa biaya ini sudah dibayar sebelum posting.']);
        $posting->post($expense, $request->user()->id);

        return to_route('admin.expenses.show', ['expense' => $expense, ...$this->reportContext($request)])
            ->with('status', 'Beban diposting. Jurnal debit beban dan kredit Kas/Bank sudah tersimpan.');
    }

    private function form(EventExpense $expense, ?EventSchedule $selected, ?int $estimateId, array $reportContext): View
    {
        $current = [$expense->expense_account_id, $expense->funding_account_id];
        $accounts = Account::where('is_active', true)->orWhereIn('id', array_filter($current))->orderBy('code')->get();

        return view('admin.expenses.form', ['groups' => AdminNavigation::groups(), 'module' => 'beban-acara',
            'expense' => $expense, 'selected' => $selected, 'estimateId' => $estimateId,
            'schedules' => $expense->exists ? collect() : EventSchedule::orderByDesc('date')->orderBy('id')->get(),
            'expenseAccounts' => $accounts->whereIn('group', Account::EXPENSE_GROUPS),
            'fundingAccounts' => $accounts->where('group', Account::CASH_BANK),
            'reportContext' => $reportContext, 'returnUrl' => $this->returnUrl($reportContext)]);
    }

    private function reportContext(Request $request): array
    {
        if ($request->query('report') !== 'expenses') {
            return [];
        }

        $validated = Validator::make($request->query(), [
            'report_schedule_id' => ['nullable', 'integer', 'exists:event_schedules,id'],
            'report_account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'report_from' => ['nullable', 'date_format:Y-m-d'],
            'report_to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('report_from'), ['after_or_equal:report_from'])],
            'report_page' => ['nullable', 'integer', 'min:1'],
            'report_group' => ['nullable', Rule::in(Account::EXPENSE_GROUPS)],
        ])->validate();

        return ['report' => 'expenses', ...array_filter($validated, fn (mixed $value): bool => $value !== null && $value !== '')];
    }

    private function returnUrl(array $reportContext): string
    {
        if (! $reportContext) {
            return route('admin.expenses.index');
        }

        return route('admin.reports.expenses', $this->reportFilters($reportContext));
    }

    private function reportFilters(array $reportContext): array
    {
        $filters = [];
        foreach (['schedule_id', 'account_id', 'from', 'to', 'page', 'group'] as $key) {
            if (isset($reportContext['report_'.$key])) {
                $filters[$key] = $reportContext['report_'.$key];
            }
        }

        return $filters;
    }
}
