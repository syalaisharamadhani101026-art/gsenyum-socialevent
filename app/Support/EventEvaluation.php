<?php

namespace App\Support;

use App\Models\EventExpense;
use App\Models\EventFinanceReview;
use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class EventEvaluation
{
    public const RULE_VERSION = 'B5-aturan-1';

    public const OCCUPANCY_TARGET = 70;

    public const ATTENDANCE_TARGET = 80;

    public function __construct(private AccountingReports $reports) {}

    public function reviewsAvailable(): bool
    {
        return Schema::hasTable('event_finance_reviews');
    }

    /** @param array<int, int> $ids
     * @return array<int, EventFinanceReview>
     */
    public function latestReviews(array $ids): array
    {
        if ($ids === [] || ! $this->reviewsAvailable()) {
            return [];
        }

        return EventFinanceReview::with('reviewer')->whereIn('event_schedule_id', $ids)
            ->orderByDesc('id')->get()->unique('event_schedule_id')->keyBy('event_schedule_id')->all();
    }

    /** @param array<int, int> $ids
     * @return array<int, array{sold: int, checked_in: int}>
     */
    public function operationalTickets(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $valid = Reservation::withIssuedTickets()->whereIn('event_schedule_id', $ids)
            ->whereHas('payments', fn (Builder $query) => $query->where('environment', 'production')
                ->where('status', 'success')->whereNotNull('verified_at')->whereNotNull('paid_at')
                ->whereNull('closed_at')->whereColumn('amount', 'reservations.total')->where('currency', 'IDR'));
        $sold = (clone $valid)->select('event_schedule_id')->selectRaw('SUM(quantity) AS total')
            ->groupBy('event_schedule_id')->pluck('total', 'event_schedule_id');
        $checked = ReservationTicket::query()->join('reservations', 'reservations.id', '=', 'reservation_tickets.reservation_id')
            ->whereIn('reservations.id', $valid->select('reservations.id'))->whereNotNull('reservation_tickets.checked_in_at')
            ->selectRaw('reservations.event_schedule_id AS schedule_id, COUNT(*) AS total')
            ->groupBy('reservations.event_schedule_id')->pluck('total', 'schedule_id');

        return collect($ids)->mapWithKeys(fn (int $id): array => [$id => [
            'sold' => (int) ($sold[$id] ?? 0), 'checked_in' => (int) ($checked[$id] ?? 0),
        ]])->all();
    }

    /** @param array<int, int> $ids
     * @return array<int, array{drafts: int, posted: int, accounting_pending: int}>
     */
    public function issueCounts(array $ids): array
    {
        $issues = array_fill_keys($ids, ['drafts' => 0, 'posted' => 0, 'accounting_pending' => 0]);
        if ($ids === []) {
            return $issues;
        }
        foreach (EventExpense::whereIn('event_schedule_id', $ids)->get(['event_schedule_id', 'status']) as $expense) {
            $issues[$expense->event_schedule_id][$expense->status === 'draft' ? 'drafts' : 'posted']++;
        }
        $payments = PaymentAttempt::query()->join('reservations', 'reservations.id', '=', 'payment_attempts.reservation_id')
            ->whereIn('reservations.event_schedule_id', $ids)->where('payment_attempts.environment', 'production')
            ->where('payment_attempts.status', 'success')
            ->get(['reservations.event_schedule_id AS schedule_id', 'payment_attempts.advance_status', 'payment_attempts.revenue_status']);
        foreach ($payments as $payment) {
            if ($payment->advance_status !== 'posted' || $payment->revenue_status !== 'posted') {
                $issues[$payment->schedule_id]['accounting_pending']++;
            }
        }

        return $issues;
    }

    /**
     * The digest covers source rows rather than model observers, so direct updates also invalidate a review.
     * Check-in fields are deliberately absent: attendance can change without reopening financial review.
     */
    public function fingerprint(EventSchedule $schedule): string
    {
        $id = $schedule->id;
        $productionReservations = DB::table('reservations')->where('event_schedule_id', $id)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('payment_attempts')
                ->whereColumn('payment_attempts.reservation_id', 'reservations.id')->where('environment', 'production'));
        $rows = [
            'schedule' => $schedule->only(['id', 'status', 'date', 'start_time', 'end_time', 'occurred_on',
                'completed_at', 'completed_by', 'capacity', 'price', 'updated_at']),
            'expenses' => DB::table('event_expenses')->where('event_schedule_id', $id)->orderBy('id')
                ->get(['id', 'status', 'event_schedule_cost_id', 'description', 'paid_on', 'amount', 'expense_account_id',
                    'funding_account_id', 'updated_at'])->all(),
            'journals' => DB::table('journal_entries')->where('event_schedule_id', $id)->orderBy('id')
                ->get(['id', 'kind', 'event_expense_id', 'reservation_id', 'payment_attempt_id',
                    'advance_journal_id', 'entry_date', 'description', 'updated_at'])->all(),
            'lines' => DB::table('journal_lines')->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
                ->where('journal_entries.event_schedule_id', $id)->orderBy('journal_lines.id')
                ->get(['journal_lines.id', 'journal_lines.journal_entry_id', 'journal_lines.position',
                    'journal_lines.account_id', 'journal_lines.account_code', 'journal_lines.account_name',
                    'journal_lines.account_group', 'journal_lines.debit', 'journal_lines.credit'])->all(),
            'payments' => DB::table('payment_attempts')->join('reservations', 'reservations.id', '=', 'payment_attempts.reservation_id')
                ->where('reservations.event_schedule_id', $id)->where('payment_attempts.environment', 'production')
                ->orderBy('payment_attempts.id')->get(['payment_attempts.id', 'payment_attempts.reservation_id',
                    'payment_attempts.status', 'payment_attempts.amount', 'payment_attempts.currency',
                    'payment_attempts.verified_at', 'payment_attempts.paid_at', 'payment_attempts.effective_paid_at',
                    'payment_attempts.provider_status', 'payment_attempts.fraud_status', 'payment_attempts.closed_at',
                    'payment_attempts.advance_status', 'payment_attempts.revenue_status',
                    'payment_attempts.advance_problem', 'payment_attempts.revenue_problem'])->all(),
            'reservations' => (clone $productionReservations)->orderBy('id')
                ->get(['id', 'status', 'quantity', 'total', 'paid_at', 'seat_released_at'])->all(),
            'tickets' => DB::table('reservation_tickets')->whereIn('reservation_id', (clone $productionReservations)->select('id'))
                ->orderBy('id')->get(['id', 'reservation_id', 'position', 'code'])->all(),
        ];

        return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
    }

    /** @param array{revenue: int, expenses: int, unmapped: int, expense_lines: int, unmapped_lines: int} $finance
     * @param  array{sold: int, checked_in: int}  $tickets
     * @param  array{drafts: int, posted: int, accounting_pending: int}  $issues
     * @return array<string, mixed>
     */
    public function assess(EventSchedule $schedule, array $finance, array $tickets, array $issues, ?EventFinanceReview $review): array
    {
        $finished = $schedule->completed_at !== null && $schedule->occurred_on !== null
            && CarbonImmutable::now('Asia/Jakarta')->greaterThanOrEqualTo(
                CarbonImmutable::parse($schedule->occurred_on->format('Y-m-d').' '.$schedule->end_time, 'Asia/Jakarta'));
        $sold = $tickets['sold'];
        $profit = $finance['revenue'] - $finance['expenses'];
        $occupancy = $schedule->capacity > 0 ? $sold / $schedule->capacity * 100 : null;
        $attendance = $sold > 0 ? $tickets['checked_in'] / $sold * 100 : null;
        $reviewStatus = ! $this->reviewsAvailable() ? 'Peninjauan belum tersedia sebelum migrasi'
            : ($review?->action === 'confirmed'
                ? ($review->rule_version === self::RULE_VERSION && $review->data_fingerprint === $this->fingerprint($schedule)
                    ? 'Sudah ditinjau' : 'Perlu ditinjau kembali')
                : 'Belum ditinjau');
        $reasons = [];
        if (! $finished) {
            $result = 'Evaluasi sementara';
            $reasons[] = $schedule->completed_at ? 'Waktu selesai pelaksanaan dalam WIB belum tercapai.'
                : 'Pelaksanaan belum dikonfirmasi atau acara belum selesai.';
        } else {
            if ($reviewStatus !== 'Sudah ditinjau') {
                $reasons[] = $reviewStatus === 'Perlu ditinjau kembali'
                    ? 'Data berubah setelah peninjauan terakhir; buka kembali dan tinjau ulang.'
                    : 'Kelengkapan data keuangan belum dikonfirmasi oleh admin.';
            }
            if ($issues['drafts'] > 0) {
                $reasons[] = $issues['drafts'].' realisasi beban masih Draf.';
            }
            if ($issues['posted'] !== $finance['expense_lines'] || $finance['unmapped_lines'] > 0) {
                $reasons[] = 'Jurnal beban belum lengkap atau akun beban belum terpetakan.';
            }
            if ($issues['accounting_pending'] > 0) {
                $reasons[] = $issues['accounting_pending'].' pembayaran operasional masih memerlukan penyelesaian pencatatan.';
            }
            if ($issues['posted'] === 0 && $review?->action === 'confirmed' && ! $review->no_expense_reason) {
                $reasons[] = 'Alasan acara tanpa biaya belum dicatat.';
            }
            if ($schedule->capacity <= 0) {
                $reasons[] = 'Kuota jadwal belum memadai untuk menghitung okupansi.';
            }
            if ($sold === 0 || $finance['revenue'] <= 0) {
                $reasons[] = 'Tiket dan pendapatan operasional sah belum memadai untuk penilaian akhir.';
            }
            if ($reasons !== []) {
                $result = 'Data belum cukup untuk penilaian akhir';
            } elseif ($profit > 0 && $sold * 100 >= $schedule->capacity * self::OCCUPANCY_TARGET) {
                $result = 'Layak dipertimbangkan untuk diulang';
                $reasons[] = 'Laba operasional positif dan okupansi operasional memenuhi target prototipe 70%.';
            } else {
                $result = 'Perlu ditinjau';
                if ($profit <= 0) {
                    $reasons[] = 'Laba operasional nol atau negatif.';
                }
                if ($sold * 100 < $schedule->capacity * self::OCCUPANCY_TARGET) {
                    $reasons[] = 'Okupansi operasional di bawah target prototipe 70%.';
                }
            }
            if ($attendance !== null) {
                $reasons[] = $sold * self::ATTENDANCE_TARGET <= $tickets['checked_in'] * 100
                    ? 'Kehadiran saat ini memenuhi target pendukung 80%.'
                    : 'Kehadiran saat ini di bawah target pendukung 80%; tidak mengubah hasil utama.';
            }
        }

        return ['result' => $result, 'reasons' => $reasons, 'review_status' => $reviewStatus,
            'review' => $review, 'finance' => $finance, 'issues' => $issues, 'sold' => $sold,
            'checked_in' => $tickets['checked_in'], 'profit' => $profit, 'occupancy' => $occupancy,
            'attendance' => $attendance, 'finished' => $finished];
    }

    /** @return array<string, mixed> */
    public function forSchedule(EventSchedule $schedule): array
    {
        $id = $schedule->id;
        $finance = $this->reports->scheduleJournalTotals([$id])[$id]
            ?? ['revenue' => 0, 'expenses' => 0, 'unmapped' => 0, 'expense_lines' => 0, 'unmapped_lines' => 0];

        return $this->assess($schedule, $finance, $this->operationalTickets([$id])[$id],
            $this->issueCounts([$id])[$id], $this->latestReviews([$id])[$id] ?? null);
    }

    public function confirmReview(EventSchedule $schedule, int $adminId, string $note, ?string $noExpenseReason): EventFinanceReview
    {
        return DB::transaction(function () use ($schedule, $adminId, $note, $noExpenseReason): EventFinanceReview {
            $schedule = EventSchedule::whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            $assessment = $this->forSchedule($schedule);
            $issues = $assessment['issues'];
            if (! $assessment['finished']) {
                throw ValidationException::withMessages(['review' => 'Acara harus selesai dan dikonfirmasi terlaksana sebelum data ditinjau.']);
            }
            if ($issues['drafts'] > 0 || $issues['accounting_pending'] > 0
                || $issues['posted'] !== $assessment['finance']['expense_lines'] || $assessment['finance']['unmapped_lines'] > 0) {
                throw ValidationException::withMessages(['review' => 'Selesaikan Draf, pemetaan, dan pencatatan jurnal terkait sebelum mengonfirmasi kelengkapan.']);
            }
            if ($issues['posted'] === 0 && blank($noExpenseReason)) {
                throw ValidationException::withMessages(['no_expense_reason' => 'Jelaskan mengapa acara ini tidak menimbulkan biaya.']);
            }
            $previous = $this->latestReviews([$schedule->id])[$schedule->id] ?? null;
            if ($previous?->action === 'confirmed') {
                throw ValidationException::withMessages(['review' => 'Peninjauan sebelumnya harus dibuka kembali dengan alasan sebelum dikonfirmasi ulang.']);
            }
            $review = new EventFinanceReview;
            $review->forceFill(['event_schedule_id' => $schedule->id, 'reviewed_by' => $adminId,
                'previous_review_id' => $previous?->id, 'action' => 'confirmed', 'rule_version' => self::RULE_VERSION, 'note' => $note,
                'no_expense_reason' => $noExpenseReason, 'data_fingerprint' => $this->fingerprint($schedule)])->save();

            return $review;
        }, 3);
    }

    public function reopenReview(EventSchedule $schedule, int $adminId, string $reason): EventFinanceReview
    {
        return DB::transaction(function () use ($schedule, $adminId, $reason): EventFinanceReview {
            $schedule = EventSchedule::whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            $previous = $this->latestReviews([$schedule->id])[$schedule->id] ?? null;
            if ($previous?->action !== 'confirmed') {
                throw ValidationException::withMessages(['review' => 'Belum ada peninjauan aktif yang dapat dibuka kembali.']);
            }
            $review = new EventFinanceReview;
            $review->forceFill(['event_schedule_id' => $schedule->id, 'reviewed_by' => $adminId,
                'previous_review_id' => $previous->id, 'action' => 'reopened', 'rule_version' => self::RULE_VERSION, 'note' => $reason,
                'data_fingerprint' => $this->fingerprint($schedule)])->save();

            return $review;
        }, 3);
    }
}
