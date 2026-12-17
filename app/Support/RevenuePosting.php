<?php

namespace App\Support;

use App\Models\Account;
use App\Models\EventSchedule;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\SocialEventAccountMapping;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class RevenuePosting
{
    public function process(PaymentAttempt $payment, ?int $adminId = null): void
    {
        foreach (['advance', 'revenue'] as $stage) {
            try {
                $this->postStage($payment->id, $stage, $adminId);
            } catch (Throwable $exception) {
                $problem = $exception instanceof ValidationException ? ($exception->errors()['accounting'][0] ?? 'source') : 'posting_failed';
                $this->recordFailure($payment->id, $stage, $problem);
                if ($stage === 'advance') {
                    break;
                }
            }
        }
    }

    private function postStage(int $paymentId, string $stage, ?int $adminId): void
    {
        DB::transaction(function () use ($paymentId, $stage, $adminId): void {
            [$schedule, $reservation, $payment] = $this->lockSource($paymentId);
            if ($payment->advance_status === 'legacy' || $payment->environment === 'unknown') {
                return;
            }
            if ($payment->environment !== 'production') {
                $payment->forceFill(['advance_status' => 'excluded', 'revenue_status' => 'excluded', 'advance_problem' => null, 'revenue_problem' => null])->save();

                return;
            }
            if (! $payment->paid_at) {
                return;
            }
            $existing = JournalEntry::where('reservation_id', $reservation->id)->where('kind', $stage)->first();
            if ($existing) {
                if ($existing->payment_attempt_id !== $payment->id) {
                    $this->reject('source');
                }
                $payment->forceFill([$stage.'_status' => 'posted', $stage.'_problem' => null])->save();

                return;
            }
            if ($stage === 'revenue' && ! $schedule->completed_at) {
                $payment->forceFill(['revenue_status' => 'waiting_event', 'revenue_problem' => null])->save();

                return;
            }
            $this->validatePayment($schedule, $reservation, $payment);
            if ($stage === 'advance') {
                $accounts = $this->mappedAccounts(['receipt_account_id' => Account::MIDTRANS_CLEARING, 'advance_account_id' => Account::CUSTOMER_ADVANCE]);
                $this->writeJournal($schedule, $reservation, $payment, 'advance', $payment->effective_paid_at->setTimezone('Asia/Jakarta')->format('Y-m-d'),
                    $accounts['receipt_account_id'], $accounts['advance_account_id'], $payment->amount, $adminId);
                $payment->forceFill(['advance_status' => 'posted', 'advance_problem' => null])->save();
            } else {
                $advance = JournalEntry::where('reservation_id', $reservation->id)->where('kind', 'advance')->with('lines')->first();
                $this->validateAdvance($advance, $schedule, $payment);
                $liability = $advance->lines->firstWhere('credit', $payment->amount);
                $accounts = $this->mappedAccounts(['revenue_account_id' => Account::EVENT_REVENUE], $liability->account_id);
                $date = $schedule->occurred_on?->format('Y-m-d');
                if (! $date || ! $schedule->completed_by || CarbonImmutable::parse($date.' '.$schedule->end_time, 'Asia/Jakarta')->isFuture()
                    || $payment->effective_paid_at->greaterThanOrEqualTo(CarbonImmutable::parse($date.' '.$schedule->start_time, 'Asia/Jakarta'))) {
                    $this->reject('not_advance');
                }
                $this->writeJournal($schedule, $reservation, $payment, 'revenue', $date, $accounts['source_liability'], $accounts['revenue_account_id'],
                    $payment->amount, $adminId ?? $schedule->completed_by, $advance);
                $payment->forceFill(['revenue_status' => 'posted', 'revenue_problem' => null])->save();
            }
        }, 3);
    }

    /** @return array{EventSchedule, Reservation, PaymentAttempt} */
    private function lockSource(int $paymentId): array
    {
        $source = PaymentAttempt::with('reservation')->findOrFail($paymentId);
        $schedule = EventSchedule::whereKey($source->reservation->event_schedule_id)->lockForUpdate()->firstOrFail();
        $reservation = Reservation::whereKey($source->reservation_id)->lockForUpdate()->firstOrFail();
        $payment = PaymentAttempt::whereKey($paymentId)->lockForUpdate()->firstOrFail();

        return [$schedule, $reservation, $payment];
    }

    private function validatePayment(EventSchedule $schedule, Reservation $reservation, PaymentAttempt $payment): void
    {
        if ($payment->status !== 'success' || ! $payment->verified_at || ! $payment->provider_transaction_id
            || ! $reservation->paid_at || $reservation->status !== 'confirmed' || $payment->amount !== $reservation->total
            || $payment->amount <= 0 || $payment->currency !== 'IDR'
            || ! in_array($schedule->status, [EventSchedule::PUBLISHED, EventSchedule::CLOSED], true)
            || ! (in_array($payment->provider_status, ['settlement', 'capture'], true))
            || ($payment->provider_status === 'capture' && ($payment->payment_type !== 'credit_card' || $payment->fraud_status !== 'accept'))
            || ($payment->provider_status === 'settlement' && ! in_array($payment->fraud_status, [null, 'accept'], true))) {
            $this->reject('payment');
        }
        if (! $payment->effective_paid_at || $payment->effective_paid_at->greaterThan($payment->verified_at)
            || ! in_array($payment->effective_time_source, ['settlement_time', 'transaction_time'], true)) {
            $this->reject('payment_date');
        }
        if ($payment->effective_paid_at->greaterThanOrEqualTo($schedule->startsAt())) {
            $this->reject('not_advance');
        }
    }

    private function validateAdvance(?JournalEntry $advance, EventSchedule $schedule, PaymentAttempt $payment): void
    {
        if (! $advance || $advance->payment_attempt_id !== $payment->id || $advance->event_schedule_id !== $schedule->id
            || $advance->entry_date->format('Y-m-d') !== $payment->effective_paid_at->setTimezone('Asia/Jakarta')->format('Y-m-d')
            || $advance->lines->count() !== 2 || $advance->lines->sum('debit') !== $payment->amount || $advance->lines->sum('credit') !== $payment->amount
            || ! $advance->lines->contains(fn (JournalLine $line): bool => $line->debit === $payment->amount && $line->credit === 0 && $line->account_group === Account::MIDTRANS_CLEARING)
            || ! $advance->lines->contains(fn (JournalLine $line): bool => $line->credit === $payment->amount && $line->debit === 0 && $line->account_group === Account::CUSTOMER_ADVANCE)) {
            $this->reject('source');
        }
    }

    /** @param array<string, string> $groups
     * @return array<string, Account>
     */
    private function mappedAccounts(array $groups, ?int $liabilityId = null): array
    {
        $mapping = SocialEventAccountMapping::whereKey(1)->lockForUpdate()->first();
        if (! $mapping) {
            $this->reject('mapping');
        }
        $ids = collect($groups)->mapWithKeys(fn (string $group, string $field): array => [$field => $mapping->{$field}]);
        if ($liabilityId) {
            $groups['source_liability'] = Account::CUSTOMER_ADVANCE;
            $ids->put('source_liability', $liabilityId);
        }
        $accounts = Account::whereIn('id', $ids->values())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $result = [];
        foreach ($groups as $field => $group) {
            $account = $accounts->get($ids[$field]);
            if (! $account || ! $account->is_active || $account->group !== $group) {
                $this->reject('mapping');
            }
            $result[$field] = $account;
        }

        return $result;
    }

    private function writeJournal(EventSchedule $schedule, Reservation $reservation, PaymentAttempt $payment, string $kind, string $date, Account $debit, Account $credit, int $amount, ?int $adminId, ?JournalEntry $advance = null): JournalEntry
    {
        $rows = collect([['account' => $debit, 'debit' => $amount, 'credit' => 0], ['account' => $credit, 'debit' => 0, 'credit' => $amount]]);
        $this->assertBalanced($rows);
        $journal = new JournalEntry;
        $journal->forceFill(['reference' => ($kind === 'advance' ? 'JM-' : 'JP-').str_replace('-', '', $date).'-'.strtoupper(bin2hex(random_bytes(8))),
            'kind' => $kind, 'event_schedule_id' => $schedule->id, 'reservation_id' => $reservation->id,
            'payment_attempt_id' => $payment->id, 'advance_journal_id' => $advance?->id, 'entry_date' => $date, 'posted_by' => $adminId,
            'description' => ($kind === 'advance' ? 'Penerimaan uang muka' : 'Pengakuan pendapatan Social Event').' — '.$reservation->code])->save();
        foreach ($rows as $position => $row) {
            $line = new JournalLine;
            $line->forceFill(['journal_entry_id' => $journal->id, 'position' => $position + 1, 'account_id' => $row['account']->id,
                'account_code' => $row['account']->code, 'account_name' => $row['account']->name, 'account_group' => $row['account']->group,
                'debit' => $row['debit'], 'credit' => $row['credit']])->save();
        }
        $this->assertBalanced($journal->lines()->get());

        return $journal;
    }

    private function assertBalanced(Collection $lines): void
    {
        if ($lines->count() !== 2 || $lines->sum('debit') <= 0 || $lines->sum('debit') !== $lines->sum('credit')
            || $lines->contains(fn ($line): bool => ($line['debit'] > 0) === ($line['credit'] > 0) || $line['debit'] < 0 || $line['credit'] < 0)) {
            $this->reject('source');
        }
    }

    private function recordFailure(int $paymentId, string $stage, string $problem): void
    {
        try {
            DB::transaction(function () use ($paymentId, $stage, $problem): void {
                [$schedule, , $payment] = $this->lockSource($paymentId);
                if ($payment->journals()->where('kind', $stage)->exists()) {
                    return;
                }
                $payment->forceFill([$stage.'_status' => $problem === 'posting_failed' ? 'failed' : 'review', $stage.'_problem' => $problem]);
                if ($stage === 'advance' && $schedule->completed_at && $payment->revenue_status !== 'posted') {
                    $payment->forceFill(['revenue_status' => 'review', 'revenue_problem' => 'source']);
                }
                $payment->save();
            }, 3);
        } catch (Throwable) {
            // A database outage must not invalidate an already committed payment or expose provider data.
        }
    }

    private function reject(string $problem): never
    {
        throw ValidationException::withMessages(['accounting' => $problem]);
    }
}
