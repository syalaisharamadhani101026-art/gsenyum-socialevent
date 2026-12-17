<?php

namespace Tests\Feature;

use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Models\User;
use App\Support\DashboardSummary;
use App\Support\TicketCheckin;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TicketCheckinTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function at(string $localTime): void
    {
        $this->travelTo(CarbonImmutable::parse($localTime, 'Asia/Jakarta'));
    }

    private function ticket(string $date = '2026-12-15', string $start = '15:00', string $end = '17:00'): ReservationTicket
    {
        $schedule = EventSchedule::factory()->published()->create([
            'date' => $date, 'start_time' => $start, 'end_time' => $end, 'capacity' => 1,
        ]);
        $reservation = Reservation::factory()->for($schedule, 'schedule')->create([
            'status' => 'confirmed', 'paid_at' => now(), 'quantity' => 1, 'total' => 350000,
        ]);
        $ticket = ReservationTicket::factory()->for($reservation)->create([
            'code' => 'GS-123456ABCDEF', 'holder_name' => 'Ayu Peserta',
        ]);
        PaymentAttempt::factory()->for($reservation)->create([
            'amount' => 350000, 'status' => 'success', 'verified_at' => now(),
            'paid_at' => now(), 'provider_status' => 'settlement',
        ]);

        return $ticket;
    }

    private function admin(): User
    {
        return User::factory()->admin()->create(['name' => 'Petugas Awal']);
    }

    public static function windowTimes(): array
    {
        return [
            'one second before opening' => ['2026-12-15 13:59:59', false, 'belum dibuka'],
            'opening at exactly 60 minutes' => ['2026-12-15 14:00:00', true, null],
            'during event' => ['2026-12-15 15:30:00', true, null],
            'exact end' => ['2026-12-15 17:00:00', true, null],
            'one second after end' => ['2026-12-15 17:00:01', false, 'sudah berakhir'],
        ];
    }

    #[DataProvider('windowTimes')]
    public function test_confirmation_uses_inclusive_wib_window(string $time, bool $accepted, ?string $problem): void
    {
        $this->at($time);
        $ticket = $this->ticket();
        $this->actingAs($this->admin());
        $response = $this->post(route('admin.checkin.confirm'), ['ticket_id' => $ticket->id]);
        $response->assertRedirectToRoute('admin.checkin.index', ['ticket' => $ticket->id]);
        if ($accepted) {
            $response->assertSessionHas('success');
            $this->assertNotNull($ticket->fresh()->checked_in_at);
            $this->assertDatabaseHas('ticket_checkin_actions', ['reservation_ticket_id' => $ticket->id, 'action' => 'confirmed']);
        } else {
            $response->assertSessionHas('warning', fn (string $message): bool => str_contains($message, $problem));
            $this->assertNull($ticket->fresh()->checked_in_at);
            $this->assertDatabaseCount('ticket_checkin_actions', 0);
        }
    }

    public function test_window_crosses_previous_wib_calendar_day(): void
    {
        $this->at('2026-12-15 23:30:00');
        $ticket = $this->ticket('2026-12-16', '00:30', '02:00');
        $this->actingAs($this->admin())->post(route('admin.checkin.confirm'), ['ticket_id' => $ticket->id])
            ->assertSessionHas('success');
        $this->assertNotNull($ticket->fresh()->checked_in_at);
    }

    public function test_unpaid_unissued_and_unverified_payments_cannot_check_in(): void
    {
        $this->at('2026-12-15 15:00:00');
        $ticket = $this->ticket();
        $admin = $this->admin();
        $this->actingAs($admin);
        $ticket->reservation->payments()->update(['verified_at' => null]);
        $this->post(route('admin.checkin.confirm'), ['ticket_id' => $ticket->id])->assertSessionHas('error');
        $ticket->reservation->payments()->update(['verified_at' => now(), 'status' => 'pending']);
        $this->post(route('admin.checkin.confirm'), ['ticket_id' => $ticket->id])->assertSessionHas('error');
        $ticket->reservation->payments()->update(['status' => 'success']);
        $ticket->reservation()->update(['paid_at' => null]);
        $this->post(route('admin.checkin.confirm'), ['ticket_id' => $ticket->id])->assertSessionHas('error');
        $ticket->reservation()->update(['paid_at' => now()]);
        $ticket->forceFill(['code' => null])->save();
        $this->post(route('admin.checkin.confirm'), ['ticket_id' => $ticket->id])->assertSessionHas('error');
        $this->assertDatabaseCount('ticket_checkin_actions', 0);
    }

    public function test_guest_and_customer_cannot_use_checkin_routes(): void
    {
        $this->at('2026-12-15 15:00:00');
        $ticket = $this->ticket();
        $this->get(route('admin.checkin.index'))->assertRedirectToRoute('admin.login');
        $this->post(route('admin.checkin.confirm'), ['ticket_id' => $ticket->id])->assertRedirectToRoute('admin.login');
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.checkin.index'))->assertForbidden();
        $this->post(route('admin.checkin.confirm'), ['ticket_id' => $ticket->id])->assertForbidden();
        $this->post(route('admin.checkin.undo', $ticket), ['reason' => 'Koreksi'])->assertForbidden();
        $this->assertNull($ticket->fresh()->checked_in_at);
    }

    public function test_repeat_undo_and_recheckin_write_one_history_row_per_real_transition(): void
    {
        $this->at('2026-12-15 15:00:00');
        $ticket = $this->ticket();
        $admin = $this->admin();
        $this->actingAs($admin);
        $this->post(route('admin.checkin.lookup'), ['code' => strtolower($ticket->code)])
            ->assertRedirectToRoute('admin.checkin.index', ['ticket' => $ticket->id]);
        $this->get(route('admin.checkin.index', ['ticket' => $ticket->id]))->assertOk()
            ->assertSee('Ayu Peserta')->assertSee('14:00')->assertSee('17:00');
        $this->post(route('admin.checkin.confirm'), ['ticket_id' => $ticket->id, 'notes' => 'Pintu A'])
            ->assertSessionHas('success');
        $this->post(route('admin.checkin.confirm'), ['ticket_id' => $ticket->id])->assertSessionHas('warning');
        $this->assertDatabaseCount('ticket_checkin_actions', 1);
        $this->post(route('admin.checkin.undo', $ticket), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post(route('admin.checkin.undo', $ticket), ['reason' => 'Tiket salah dipindai'])
            ->assertSessionHas('info');
        $this->post(route('admin.checkin.undo', $ticket), ['reason' => 'Ulang'])->assertSessionHas('warning');
        $this->assertDatabaseCount('ticket_checkin_actions', 2);
        $this->assertNull($ticket->fresh()->checked_in_at);
        $this->assertDatabaseHas('ticket_checkin_actions', ['action' => 'cancelled',
            'note' => 'Tiket salah dipindai', 'admin_name' => 'Petugas Awal', 'prior_staff_name' => 'Petugas Awal', 'prior_note' => 'Pintu A']);
        $admin->update(['name' => 'Nama Baru']);
        $this->post(route('admin.checkin.confirm'), ['ticket_id' => $ticket->id])->assertSessionHas('success');
        $this->assertDatabaseCount('ticket_checkin_actions', 3);
        $this->get(route('admin.checkin.index', ['ticket' => $ticket->id]))->assertOk()
            ->assertSee('Petugas Awal')->assertSee('Nama Baru')->assertSee('Tiket salah dipindai');
    }

    public function test_undo_after_event_end_preserves_legacy_state_evidence(): void
    {
        $this->at('2026-12-16 10:00:00');
        $ticket = $this->ticket();
        $ticket->forceFill(['checked_in_at' => CarbonImmutable::parse('2026-12-15 15:30', 'Asia/Jakarta'),
            'checked_in_by' => 'Petugas Lama', 'checkin_notes' => 'Pintu Utama'])->save();
        $this->actingAs($this->admin())->get(route('admin.checkin.index', ['ticket' => $ticket->id]))
            ->assertOk()->assertSee('Check-in lama tidak memiliki riwayat');
        $this->post(route('admin.checkin.undo', $ticket), ['reason' => 'Koreksi pascaacara'])->assertSessionHas('info');
        $this->assertNull($ticket->fresh()->checked_in_at);
        $this->assertDatabaseHas('ticket_checkin_actions', ['action' => 'cancelled', 'note' => 'Koreksi pascaacara',
            'prior_staff_name' => 'Petugas Lama', 'prior_note' => 'Pintu Utama']);
        $this->post(route('admin.checkin.confirm'), ['ticket_id' => $ticket->id])->assertSessionHas('warning');
    }

    public function test_failed_history_insert_rolls_back_ticket_status(): void
    {
        $this->at('2026-12-15 15:00:00');
        $ticket = $this->ticket();
        DB::statement("CREATE TRIGGER reject_checkin_history BEFORE INSERT ON ticket_checkin_actions BEGIN SELECT RAISE(ABORT, 'history unavailable'); END");
        $admin = $this->admin();
        try {
            app(TicketCheckin::class)->confirm($ticket->id, $admin, null);
            $this->fail('Penyimpanan riwayat seharusnya gagal.');
        } catch (QueryException) {
        }
        $this->assertNull($ticket->fresh()->checked_in_at);
        $this->assertDatabaseCount('ticket_checkin_actions', 0);
    }

    public function test_dss_attendance_tracks_current_valid_tickets_not_history_rows(): void
    {
        $this->at('2026-12-15 15:00:00');
        $ticket = $this->ticket();
        $admin = $this->admin();
        $this->actingAs($admin);
        $summary = app(DashboardSummary::class);
        $this->assertSame(0.0, $summary->executiveDSS()['overallAttendanceRate']);
        $this->post(route('admin.checkin.confirm'), ['ticket_id' => $ticket->id]);
        $this->assertSame(100.0, $summary->executiveDSS()['overallAttendanceRate']);
        $this->post(route('admin.checkin.undo', $ticket), ['reason' => 'Koreksi']);
        $this->assertSame(0.0, $summary->executiveDSS()['overallAttendanceRate']);
        $this->post(route('admin.checkin.confirm'), ['ticket_id' => $ticket->id]);
        $this->assertSame(100.0, $summary->executiveDSS()['overallAttendanceRate']);
        $this->assertDatabaseCount('ticket_checkin_actions', 3);
        $ticket->reservation->payments()->update(['status' => 'review']);
        $this->assertSame(0.0, $summary->executiveDSS()['overallAttendanceRate']);
    }

    public function test_zero_sold_tickets_has_zero_attendance_without_division_error(): void
    {
        $this->at('2026-12-15 15:00:00');
        EventSchedule::factory()->create(['date' => '2026-12-15']);
        $this->assertSame(0, app(DashboardSummary::class)->executiveDSS()['totalCheckedInTickets'] ?? 0);
        $this->assertSame(0.0, app(DashboardSummary::class)->executiveDSS()['overallAttendanceRate']);
    }
}
