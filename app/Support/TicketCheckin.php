<?php

namespace App\Support;

use App\Models\EventSchedule;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class TicketCheckin
{
    public function canConfirm(ReservationTicket $ticket): bool
    {
        return $this->eligibilityProblem($ticket) === null
            && $this->windowProblem($ticket->reservation->schedule) === null
            && ! $ticket->isCheckedIn();
    }

    public function eligibilityProblem(ReservationTicket $ticket): ?string
    {
        if (! is_string($ticket->code) || trim($ticket->code) === '' || ! $ticket->reservation->hasDownloadableTickets()) {
            return 'Tiket belum terbit atau pembayaran belum terverifikasi untuk check-in.';
        }

        return null;
    }

    public function windowProblem(EventSchedule $schedule): ?string
    {
        $now = CarbonImmutable::now('Asia/Jakarta');
        if ($now->lessThan($schedule->startsAt()->subHour())) {
            return 'Check-in belum dibuka. Konfirmasi tersedia mulai 60 menit sebelum acara.';
        }
        if ($now->greaterThan($schedule->endsAt())) {
            return 'Acara sudah berakhir. Check-in baru tidak dapat dikonfirmasi.';
        }

        return null;
    }

    /** @return array{level: string, message: string} */
    public function confirm(int $ticketId, User $admin, ?string $note): array
    {
        abort_unless($admin->is_admin, 403);

        return DB::transaction(function () use ($ticketId, $admin, $note): array {
            $ticket = $this->lockTicket($ticketId);
            $ticket->load('reservation.schedule', 'reservation.payments', 'reservation.tickets');
            if ($problem = $this->eligibilityProblem($ticket)) {
                return ['level' => 'error', 'message' => $problem];
            }
            if ($ticket->isCheckedIn()) {
                return ['level' => 'warning', 'message' => 'Tiket ini sudah check-in. Konfirmasi ganda tidak dicatat.'];
            }
            if ($problem = $this->windowProblem($ticket->reservation->schedule)) {
                return ['level' => 'warning', 'message' => $problem];
            }

            $now = CarbonImmutable::now('Asia/Jakarta');
            $ticket->forceFill(['checked_in_at' => $now, 'checked_in_by' => mb_substr($admin->name, 0, 100), 'checkin_notes' => $note])->save();
            $this->record($ticket, $admin, 'confirmed', $now, $note);

            return ['level' => 'success', 'message' => 'Check-in berhasil untuk '.$ticket->holder_name.'.'];
        }, 3);
    }

    /** @return array{level: string, message: string} */
    public function undo(int $ticketId, User $admin, string $reason): array
    {
        abort_unless($admin->is_admin, 403);

        return DB::transaction(function () use ($ticketId, $admin, $reason): array {
            $ticket = $this->lockTicket($ticketId);
            if (! $ticket->isCheckedIn()) {
                return ['level' => 'warning', 'message' => 'Tiket ini belum check-in atau pembatalannya sudah dicatat.'];
            }

            $now = CarbonImmutable::now('Asia/Jakarta');
            $prior = ['prior_checked_in_at' => $ticket->checked_in_at,
                'prior_staff_name' => $ticket->checked_in_by, 'prior_note' => $ticket->checkin_notes];
            $ticket->forceFill(['checked_in_at' => null, 'checked_in_by' => null, 'checkin_notes' => null])->save();
            $this->record($ticket, $admin, 'cancelled', $now, $reason, $prior);

            return ['level' => 'info', 'message' => 'Check-in tiket '.$ticket->code.' dibatalkan. Alasannya tersimpan dalam riwayat.'];
        }, 3);
    }

    private function lockTicket(int $ticketId): ReservationTicket
    {
        $source = ReservationTicket::with('reservation')->findOrFail($ticketId);
        EventSchedule::whereKey($source->reservation->event_schedule_id)->lockForUpdate()->firstOrFail();
        Reservation::whereKey($source->reservation_id)->lockForUpdate()->firstOrFail();

        return ReservationTicket::whereKey($ticketId)->lockForUpdate()->firstOrFail();
    }

    /** @param array{prior_checked_in_at?: mixed, prior_staff_name?: ?string, prior_note?: ?string} $prior */
    private function record(ReservationTicket $ticket, User $admin, string $action, CarbonImmutable $at, ?string $note, array $prior = []): void
    {
        DB::table('ticket_checkin_actions')->insert([
            'reservation_ticket_id' => $ticket->id, 'admin_user_id' => $admin->id,
            'admin_name' => $admin->name, 'action' => $action, 'occurred_at' => $at,
            'note' => $note, 'prior_checked_in_at' => $prior['prior_checked_in_at'] ?? null,
            'prior_staff_name' => $prior['prior_staff_name'] ?? null,
            'prior_note' => $prior['prior_note'] ?? null,
            'created_at' => $at, 'updated_at' => $at,
        ]);
    }
}
