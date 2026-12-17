<?php

namespace App\Support;

use App\Models\Account;
use App\Models\EventExpense;
use App\Models\EventSchedule;
use App\Models\EventScheduleCost;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ExpensePosting
{
    public static function rules(): array
    {
        return [
            'event_schedule_id' => ['required', 'integer', 'exists:event_schedules,id'],
            'event_schedule_cost_id' => ['nullable', 'integer', 'exists:event_schedule_costs,id'],
            'description' => ['required', 'string', 'max:1000'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:today'],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'expense_account_id' => ['required', 'integer', 'exists:accounts,id'],
            'funding_account_id' => ['required', 'integer', 'exists:accounts,id'],
        ];
    }

    /** @param array{event_schedule_id: int|string, event_schedule_cost_id?: int|string|null, description: string, paid_on: string, amount: int|string, expense_account_id: int|string, funding_account_id: int|string} $data */
    public function saveDraft(array $data, int $adminId, ?EventExpense $expense = null): EventExpense
    {
        return DB::transaction(function () use ($data, $adminId, $expense): EventExpense {
            $schedule = EventSchedule::whereKey($expense?->event_schedule_id ?? $data['event_schedule_id'])->lockForUpdate()->firstOrFail();
            $draft = $expense ? EventExpense::whereKey($expense->id)->lockForUpdate()->firstOrFail() : new EventExpense;
            abort_if($draft->exists && $draft->status !== 'draft', 409, 'Beban yang sudah diposting bersifat baca saja.');
            if ($draft->exists && (int) $data['event_schedule_id'] !== $schedule->id) {
                throw ValidationException::withMessages(['event_schedule_id' => 'Jadwal pada realisasi yang sudah disimpan tidak dapat diganti.']);
            }
            $estimate = null;
            if (! empty($data['event_schedule_cost_id'])) {
                $estimate = EventScheduleCost::whereKey($data['event_schedule_cost_id'])->where('event_schedule_id', $schedule->id)->lockForUpdate()->first();
                if (! $estimate) {
                    throw ValidationException::withMessages(['event_schedule_cost_id' => 'Estimasi harus berasal dari jadwal yang dipilih.']);
                }
                if (EventExpense::where('event_schedule_cost_id', $estimate->id)->when($draft->exists, fn ($query) => $query->whereKeyNot($draft->id))->exists()) {
                    throw ValidationException::withMessages(['event_schedule_cost_id' => 'Baris estimasi ini sudah mempunyai realisasi. Buka realisasi yang ada.']);
                }
            }
            $this->accounts((int) $data['expense_account_id'], (int) $data['funding_account_id']);
            $draft->fill(collect($data)->only(['description', 'paid_on', 'amount', 'expense_account_id', 'funding_account_id'])->all());
            if (! $draft->exists) {
                $draft->forceFill(['reference' => 'BEB-'.now()->format('ym').'-'.strtoupper(bin2hex(random_bytes(8))),
                    'event_schedule_id' => $schedule->id, 'status' => 'draft', 'created_by' => $adminId]);
            }
            if (! $draft->exists || $draft->event_schedule_cost_id !== $estimate?->id) {
                $draft->forceFill(['event_schedule_cost_id' => $estimate?->id, 'estimate_name' => $estimate?->name, 'estimate_amount' => $estimate?->amount]);
            }
            $draft->save();

            return $draft;
        }, 3);
    }

    public function post(EventExpense $expense, int $adminId): JournalEntry
    {
        return DB::transaction(function () use ($expense, $adminId): JournalEntry {
            EventSchedule::whereKey($expense->event_schedule_id)->lockForUpdate()->firstOrFail();
            $expense = EventExpense::whereKey($expense->id)->lockForUpdate()->firstOrFail();
            if ($expense->status === 'posted') {
                return $expense->journal()->firstOrFail();
            }
            Validator::make($expense->only(['amount', 'paid_on']), [
                'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
                'paid_on' => ['required', 'date', 'before_or_equal:today'],
            ])->validate();
            $accounts = $this->accounts((int) $expense->expense_account_id, (int) $expense->funding_account_id);
            $rows = [
                ['account' => $accounts->get($expense->expense_account_id), 'debit' => $expense->amount, 'credit' => 0],
                ['account' => $accounts->get($expense->funding_account_id), 'debit' => 0, 'credit' => $expense->amount],
            ];
            $this->assertBalanced(collect($rows));
            $journal = new JournalEntry;
            $journal->forceFill(['reference' => 'JB-'.now()->format('ym').'-'.strtoupper(bin2hex(random_bytes(8))),
                'event_expense_id' => $expense->id, 'event_schedule_id' => $expense->event_schedule_id,
                'entry_date' => $expense->paid_on, 'description' => $expense->description, 'posted_by' => $adminId])->save();
            foreach ($rows as $position => $row) {
                $line = new JournalLine;
                $line->forceFill(['journal_entry_id' => $journal->id, 'position' => $position + 1,
                    'account_id' => $row['account']->id, 'account_code' => $row['account']->code,
                    'account_name' => $row['account']->name, 'account_group' => $row['account']->group,
                    'debit' => $row['debit'], 'credit' => $row['credit']])->save();
            }
            $this->assertBalanced($journal->lines()->get());
            $expense->forceFill(['status' => 'posted', 'posted_by' => $adminId, 'posted_at' => now()])->save();

            return $journal;
        }, 3);
    }

    /** @return Collection<int, Account> */
    private function accounts(int $expenseId, int $fundingId): Collection
    {
        $accounts = Account::whereIn('id', [$expenseId, $fundingId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $debit = $accounts->get($expenseId);
        $credit = $accounts->get($fundingId);
        $errors = [];
        if (! $debit || ! $debit->is_active || ! in_array($debit->group, Account::EXPENSE_GROUPS, true)) {
            $errors['expense_account_id'] = 'Pilih akun beban aktif dari kelompok Beban Langsung atau Beban Operasional Acara.';
        }
        if (! $credit || ! $credit->is_active || $credit->group !== Account::CASH_BANK) {
            $errors['funding_account_id'] = 'Pilih sumber dana dari akun Kas/Bank aktif.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $accounts;
    }

    private function assertBalanced(Collection $lines): void
    {
        if ($lines->count() !== 2 || $lines->sum('debit') <= 0 || $lines->sum('debit') !== $lines->sum('credit')
            || $lines->contains(fn ($line): bool => ($line['debit'] > 0) === ($line['credit'] > 0) || $line['debit'] < 0 || $line['credit'] < 0)) {
            throw ValidationException::withMessages(['journal' => 'Jurnal beban harus memiliki debit dan kredit positif yang seimbang. Posting dibatalkan.']);
        }
    }
}
