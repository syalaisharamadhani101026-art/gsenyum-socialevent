<?php

namespace App\Support;

use App\Models\EventSchedule;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class DashboardSummary
{
    public function __construct(private AccountingReports $reports, private EventEvaluation $evaluation) {}

    /** @param array{from: string, to: string, period?: string} $filters */
    public function forPeriod(array $filters): array
    {
        $financials = $this->reports->dashboard($filters);
        $from = CarbonImmutable::parse($filters['from'], 'Asia/Jakarta');
        $to = CarbonImmutable::parse($filters['to'], 'Asia/Jakarta');

        return [
            'financials' => $financials,
            'tickets' => $this->tickets($filters),
            'trend' => $this->trend($financials, $from, $to),
            'periodLabel' => $from->locale('id')->translatedFormat('j F Y').' – '.$to->locale('id')->translatedFormat('j F Y'),
            'dss' => $this->executiveDSS($filters),
        ];
    }

    /** @param array{from?: string, to?: string, schedule_id?: int|string|null} $filters */
    public function executiveDSS(array $filters = []): array
    {
        $filters = $this->normalizedFilters($filters);
        $scope = $this->scheduleScope($filters);
        $eventMetrics = (clone $scope)->with('master.eventCategory')->orderBy('date')->orderBy('id')->paginate(10)->withQueryString();
        $scheduleIds = $eventMetrics->getCollection()->pluck('id')->all();
        $soldBySchedule = $this->soldBySchedule($scheduleIds);
        $checkedBySchedule = $this->checkedBySchedule($scheduleIds);
        $financialBySchedule = $this->reports->scheduleJournalTotals($scheduleIds);
        $operationalBySchedule = $this->evaluation->operationalTickets($scheduleIds);
        $issuesBySchedule = $this->evaluation->issueCounts($scheduleIds);
        $reviewsBySchedule = $this->evaluation->latestReviews($scheduleIds);
        $now = CarbonImmutable::now('Asia/Jakarta');

        $eventMetrics->getCollection()->transform(function (EventSchedule $schedule) use ($soldBySchedule, $checkedBySchedule, $financialBySchedule, $operationalBySchedule, $issuesBySchedule, $reviewsBySchedule, $now): array {
            $sold = $soldBySchedule[$schedule->id]['sold'] ?? 0;
            $checkedIn = $checkedBySchedule[$schedule->id] ?? 0;
            $finance = $financialBySchedule[$schedule->id] ?? ['revenue' => 0, 'expenses' => 0, 'unmapped' => 0, 'expense_lines' => 0, 'unmapped_lines' => 0];
            $started = $schedule->completed_at !== null || $now->greaterThanOrEqualTo($schedule->startsAt());
            $state = $schedule->completed_at ? 'Terlaksana' : ($now->lessThan($schedule->startsAt()) ? 'Mendatang'
                : ($now->lessThanOrEqualTo($schedule->endsAt()) ? 'Berlangsung' : 'Selesai; belum dikonfirmasi'));
            $financialNote = $finance['unmapped_lines'] > 0 ? 'Akun beban belum terpetakan'
                : ($finance['revenue'] === 0 ? 'Belum ada pendapatan diakui'
                    : ($finance['expense_lines'] === 0 ? 'Belum ada beban Diposting' : 'Selisih jurnal tercatat'));
            $profit = $finance['revenue'] !== 0 && $finance['expense_lines'] > 0 && $finance['unmapped_lines'] === 0
                ? $finance['revenue'] - $finance['expenses'] : null;
            $evaluation = $this->evaluation->assess($schedule, $finance,
                $operationalBySchedule[$schedule->id] ?? ['sold' => 0, 'checked_in' => 0],
                $issuesBySchedule[$schedule->id] ?? ['drafts' => 0, 'posted' => 0, 'accounting_pending' => 0],
                $reviewsBySchedule[$schedule->id] ?? null);

            return [
                'id' => $schedule->id, 'title' => $schedule->title,
                'category' => $schedule->master?->categoryName() ?: 'Umum', 'location' => $schedule->location,
                'date' => ($schedule->completed_at ? $schedule->occurred_on : $schedule->date)->format('d/m/Y'),
                'state' => $state, 'capacity' => $schedule->capacity, 'sold' => $sold,
                'occupancy' => $schedule->capacity > 0 ? round($sold / $schedule->capacity * 100, 1) : null,
                'checked_in' => $checkedIn, 'attendance' => $started ? ($sold > 0 ? round($checkedIn / $sold * 100, 1) : 0.0) : null,
                'sandbox' => $soldBySchedule[$schedule->id]['sandbox'] ?? 0,
                'revenue' => $finance['revenue'], 'expenses' => $finance['expenses'],
                'profit' => $profit, 'margin' => $profit !== null && $finance['revenue'] > 0 ? round($profit / $finance['revenue'] * 100, 1) : null,
                'financial_note' => $financialNote, 'evaluation' => $evaluation,
            ];
        });

        $startedScope = (clone $scope)->where(function (Builder $query) use ($now): void {
            $query->whereNotNull('completed_at')->orWhereDate('date', '<', $now->format('Y-m-d'))
                ->orWhere(fn (Builder $today) => $today->whereDate('date', $now->format('Y-m-d'))
                    ->whereTime('start_time', '<=', $now->format('H:i:s')));
        });
        $startedIds = (clone $startedScope)->select('event_schedules.id');
        $valid = Reservation::withIssuedTickets()->whereIn('event_schedule_id', $startedIds);
        $totalSold = (int) (clone $valid)->sum('quantity');
        $totalCheckedIn = (int) ReservationTicket::query()->join('reservations', 'reservations.id', '=', 'reservation_tickets.reservation_id')
            ->whereIn('reservations.id', $valid->select('reservations.id'))->whereNotNull('reservation_tickets.checked_in_at')->count();

        return [
            'eventMetrics' => $eventMetrics, 'schedules' => $eventMetrics->total(),
            'totalSoldTickets' => $totalSold, 'totalCheckedInTickets' => $totalCheckedIn,
            'overallAttendanceRate' => $totalSold > 0 ? round($totalCheckedIn / $totalSold * 100, 1) : 0.0,
        ];
    }

    private function tickets(array $filters): array
    {
        $scope = EventSchedule::query()->whereNotNull('completed_at')
            ->whereDate('occurred_on', '>=', $filters['from'])->whereDate('occurred_on', '<=', $filters['to']);
        if (! empty($filters['schedule_id'])) {
            $scope->whereKey($filters['schedule_id']);
        }
        $scheduleIds = (clone $scope)->select('event_schedules.id');
        $valid = Reservation::withIssuedTickets()->whereIn('event_schedule_id', $scheduleIds);
        $capacity = (int) (clone $scope)->sum('capacity');
        $sold = (int) (clone $valid)->sum('quantity');
        $sandbox = (int) (clone $valid)->whereHas('payments', fn (Builder $query) => $query->where('environment', 'sandbox')
            ->where('status', 'success')->whereNotNull('verified_at')->whereNotNull('paid_at')->whereNull('closed_at')
            ->whereColumn('amount', 'reservations.total')->where('currency', 'IDR'))->sum('quantity');
        $checkedIn = (int) ReservationTicket::query()->join('reservations', 'reservations.id', '=', 'reservation_tickets.reservation_id')
            ->whereIn('reservations.id', $valid->select('reservations.id'))->whereNotNull('reservation_tickets.checked_in_at')->count();

        return ['performances' => (int) (clone $scope)->count(), 'capacity' => $capacity, 'sold' => $sold,
            'unfilled' => max(0, $capacity - $sold), 'sandbox' => $sandbox, 'checked_in' => $checkedIn,
            'occupancy' => $capacity > 0 ? round($sold / $capacity * 100, 1) : null,
            'attendance' => $sold > 0 ? round($checkedIn / $sold * 100, 1) : 0.0];
    }

    /** @param array{from?: string, to?: string, schedule_id?: int|string|null} $filters
     * @return array{from: string, to: string, schedule_id?: int|string|null}
     */
    private function normalizedFilters(array $filters): array
    {
        if (! isset($filters['from'], $filters['to'])) {
            $month = CarbonImmutable::now('Asia/Jakarta')->startOfMonth();
            $filters['from'] = $month->format('Y-m-d');
            $filters['to'] = $month->endOfMonth()->format('Y-m-d');
        }

        return $filters;
    }

    /** @param array{from: string, to: string, schedule_id?: int|string|null} $filters */
    private function scheduleScope(array $filters): Builder
    {
        $query = EventSchedule::query()->where(function (Builder $query) use ($filters): void {
            $query->where(fn (Builder $completed) => $completed->whereNotNull('completed_at')
                ->whereDate('occurred_on', '>=', $filters['from'])->whereDate('occurred_on', '<=', $filters['to']))
                ->orWhere(fn (Builder $scheduled) => $scheduled->whereNull('completed_at')
                    ->whereDate('date', '>=', $filters['from'])->whereDate('date', '<=', $filters['to']));
        })->where(fn (Builder $query) => $query->whereIn('status', [EventSchedule::PUBLISHED, EventSchedule::CLOSED])
            ->orWhereNotNull('completed_at'));
        if (! empty($filters['schedule_id'])) {
            $query->whereKey($filters['schedule_id']);
        }

        return $query;
    }

    /** @param array<int, int> $scheduleIds
     * @return array<int, array{sold: int, sandbox: int}>
     */
    private function soldBySchedule(array $scheduleIds): array
    {
        if ($scheduleIds === []) {
            return [];
        }
        $rows = Reservation::withIssuedTickets()->whereIn('event_schedule_id', $scheduleIds)
            ->select('event_schedule_id')->selectRaw('SUM(quantity) AS sold')->groupBy('event_schedule_id')->get();
        $sandbox = Reservation::withIssuedTickets()->whereIn('event_schedule_id', $scheduleIds)
            ->whereHas('payments', fn (Builder $query) => $query->where('environment', 'sandbox')->where('status', 'success')
                ->whereNotNull('verified_at')->whereNotNull('paid_at')->whereNull('closed_at')
                ->whereColumn('amount', 'reservations.total')->where('currency', 'IDR'))
            ->select('event_schedule_id')->selectRaw('SUM(quantity) AS sold')->groupBy('event_schedule_id')->pluck('sold', 'event_schedule_id');
        $result = [];
        foreach ($rows as $row) {
            $result[$row->event_schedule_id] = ['sold' => (int) $row->sold, 'sandbox' => (int) ($sandbox[$row->event_schedule_id] ?? 0)];
        }

        return $result;
    }

    /** @param array<int, int> $scheduleIds
     * @return array<int, int>
     */
    private function checkedBySchedule(array $scheduleIds): array
    {
        if ($scheduleIds === []) {
            return [];
        }

        return ReservationTicket::query()->join('reservations', 'reservations.id', '=', 'reservation_tickets.reservation_id')
            ->whereIn('reservations.id', Reservation::withIssuedTickets()->whereIn('event_schedule_id', $scheduleIds)->select('reservations.id'))
            ->whereNotNull('reservation_tickets.checked_in_at')
            ->selectRaw('reservations.event_schedule_id AS schedule_id, COUNT(*) AS total')
            ->groupBy('reservations.event_schedule_id')->pluck('total', 'schedule_id')->map(fn (mixed $value): int => (int) $value)->all();
    }

    private function trend(array $financials, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $sameMonth = $from->format('Y-m') === $to->format('Y-m');
        $monthCount = ($to->year - $from->year) * 12 + $to->month - $from->month + 1;
        $monthsPerPoint = (int) ceil($monthCount / 6);
        $buckets = [];
        $start = $from;
        while ($start->lessThanOrEqualTo($to)) {
            $end = $sameMonth ? $start->addDays(6)->min($to)
                : $start->startOfMonth()->addMonths($monthsPerPoint - 1)->endOfMonth()->startOfDay()->min($to);
            $buckets[] = ['from' => $start->format('Y-m-d'), 'to' => $end->format('Y-m-d'),
                'label' => $sameMonth ? $start->format('j').'–'.$end->locale('id')->translatedFormat('j M')
                    : ($monthsPerPoint === 1 ? $start->locale('id')->translatedFormat('M Y')
                        : $start->locale('id')->translatedFormat('M Y').'–'.$end->locale('id')->translatedFormat('M Y')),
                'revenue' => 0, 'expenses' => 0];
            $start = $end->addDay();
        }
        foreach (['revenue' => 'revenueByDate', 'expenses' => 'expensesByDate'] as $series => $source) {
            foreach ($financials[$source] as $row) {
                foreach ($buckets as &$bucket) {
                    if ($row->date >= $bucket['from'] && $row->date <= $bucket['to']) {
                        $bucket[$series] += (int) $row->amount;
                        break;
                    }
                }
                unset($bucket);
            }
        }
        $values = [...array_column($buckets, 'revenue'), ...array_column($buckets, 'expenses'), 0];
        $minimum = min($values);
        $maximum = max(max($values), $minimum + 1);
        $y = static fn (int|float $amount): float => round(240 - ($amount - $minimum) / ($maximum - $minimum) * 210, 2);
        $paths = ['revenue' => [], 'expenses' => []];
        foreach ($buckets as $index => &$bucket) {
            $bucket['x'] = count($buckets) === 1 ? 490 : round(110 + $index / (count($buckets) - 1) * 760, 2);
            foreach (array_keys($paths) as $series) {
                $bucket[$series.'_y'] = $y($bucket[$series]);
                $paths[$series][] = $bucket['x'].','.$bucket[$series.'_y'];
            }
        }
        unset($bucket);
        $axis = [];
        for ($index = 0; $index <= 3; $index++) {
            $amount = (int) round($minimum + ($maximum - $minimum) * $index / 3);
            $axis[] = ['y' => $y($amount), 'label' => 'Rp '.number_format($amount, 0, ',', '.')];
        }

        return ['buckets' => $buckets, 'paths' => array_map(fn (array $points): string => implode(' ', $points), $paths),
            'axis' => $axis, 'grouping' => $sameMonth ? 'Per pekan' : ($monthsPerPoint === 1 ? 'Per bulan' : 'Per '.$monthsPerPoint.' bulan'),
            'empty' => $financials['revenueByDate']->isEmpty() && $financials['expensesByDate']->isEmpty()];
    }
}
