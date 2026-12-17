<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventSchedule;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Support\AdminNavigation;
use App\Support\TicketCheckin;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class CheckinController extends Controller
{
    public function index(Request $request, TicketCheckin $checkin): View
    {
        $filters = $request->validate([
            'schedule_id' => ['nullable', 'integer', 'exists:event_schedules,id'],
            'ticket' => ['nullable', 'integer', 'exists:reservation_tickets,id'],
        ]);
        $scheduleId = $filters['schedule_id'] ?? null;
        $schedules = EventSchedule::orderByDesc('date')->get();
        $tickets = ReservationTicket::with(['reservation.schedule', 'reservation.tickets', 'reservation.payments'])
            ->whereNotNull('code')
            ->whereHas('reservation', fn ($query) => $query->where('status', 'confirmed')->whereNotNull('paid_at')
                ->when($scheduleId, fn ($query) => $query->where('event_schedule_id', $scheduleId)))
            ->get()->filter(fn (ReservationTicket $ticket): bool => $checkin->eligibilityProblem($ticket) === null);
        $totalPaid = $tickets->count();
        $totalCheckedIn = $tickets->whereNotNull('checked_in_at')->count();
        $attendanceRate = $totalPaid > 0 ? round($totalCheckedIn / $totalPaid * 100, 1) : 0;
        $recentCheckins = $tickets->whereNotNull('checked_in_at')->sortByDesc('checked_in_at')->take(20);
        $selectedTicket = isset($filters['ticket'])
            ? ReservationTicket::with(['reservation.schedule', 'reservation.tickets', 'reservation.payments'])
                ->findOrFail($filters['ticket']) : null;
        $history = $selectedTicket ? DB::table('ticket_checkin_actions')->where('reservation_ticket_id', $selectedTicket->id)
            ->orderByDesc('id')->get()->map(function (object $action): object {
                $action->occurred_at = CarbonImmutable::parse($action->occurred_at, 'Asia/Jakarta');
                $action->prior_checked_in_at = $action->prior_checked_in_at
                    ? CarbonImmutable::parse($action->prior_checked_in_at, 'Asia/Jakarta') : null;

                return $action;
            }) : collect();
        $legacyCheckin = ($selectedTicket && $selectedTicket->isCheckedIn() && $history->isEmpty())
            || ($history->isNotEmpty() && $history->last()->action === 'cancelled');

        return view('admin.checkin.index', [
            'groups' => AdminNavigation::groups(),
            'module' => 'validasi-tiket',
            'schedules' => $schedules,
            'selectedScheduleId' => $scheduleId,
            'totalPaid' => $totalPaid,
            'totalCheckedIn' => $totalCheckedIn,
            'attendanceRate' => $attendanceRate,
            'recentCheckins' => $recentCheckins,
            'selectedTicket' => $selectedTicket,
            'history' => $history,
            'legacyCheckin' => $legacyCheckin,
            'eligibilityProblem' => $selectedTicket ? $checkin->eligibilityProblem($selectedTicket) : null,
            'windowProblem' => $selectedTicket ? $checkin->windowProblem($selectedTicket->reservation->schedule) : null,
            'canConfirm' => $selectedTicket && $checkin->canConfirm($selectedTicket),
        ]);
    }

    public function lookup(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);
        $code = mb_strtoupper(trim($data['code']));
        $ticket = ReservationTicket::where('code', $code)->first();
        if (! $ticket) {
            $ticket = Reservation::where('code', $code)->first()?->tickets()->first();
        }
        if (! $ticket) {
            return back()->with('searchError', 'Kode tiket atau reservasi tidak ditemukan. Periksa kembali kode.');
        }

        return to_route('admin.checkin.index', ['ticket' => $ticket->id]);
    }

    public function confirm(Request $request, TicketCheckin $checkin): RedirectResponse
    {
        $data = $request->validate(['ticket_id' => ['required', 'integer', 'exists:reservation_tickets,id'],
            'notes' => ['nullable', 'string', 'max:255']]);
        try {
            $result = $checkin->confirm((int) $data['ticket_id'], $request->user(), isset($data['notes']) ? trim($data['notes']) : null);
        } catch (Throwable) {
            Log::error('Ticket check-in storage failed.', ['ticket_id' => $data['ticket_id']]);

            return to_route('admin.checkin.index', ['ticket' => $data['ticket_id']])
                ->with('error', 'Check-in belum tersimpan karena riwayat tidak tersedia. Coba lagi atau hubungi admin.');
        }

        return to_route('admin.checkin.index', ['ticket' => $data['ticket_id']])->with($result['level'], $result['message']);
    }

    public function undo(Request $request, ReservationTicket $ticket, TicketCheckin $checkin): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $reason = trim($data['reason']);
        if ($reason === '') {
            return back()->withErrors(['reason' => 'Alasan pembatalan wajib diisi.']);
        }
        try {
            $result = $checkin->undo($ticket->id, $request->user(), $reason);
        } catch (Throwable) {
            Log::error('Ticket check-in reversal storage failed.', ['ticket_id' => $ticket->id]);

            return to_route('admin.checkin.index', ['ticket' => $ticket->id])
                ->with('error', 'Pembatalan belum tersimpan karena riwayat tidak tersedia. Coba lagi atau hubungi admin.');
        }

        return to_route('admin.checkin.index', ['ticket' => $ticket->id])->with($result['level'], $result['message']);
    }
}
