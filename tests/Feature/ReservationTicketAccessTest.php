<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\ReservationTicket;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ReservationTicketAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function order(): Reservation
    {
        $reservation = Reservation::factory()->create(['buyer_name' => 'Pembeli Privat', 'buyer_email' => 'buyer@example.test',
            'status' => 'confirmed', 'paid_at' => now(), 'quantity' => 3]);
        ReservationTicket::factory()->for($reservation)->count(3)->sequence(
            ['position' => 1, 'holder_name' => 'Ayu Peserta', 'code' => 'GS-A1B2C3D4E5F6'],
            ['position' => 2, 'holder_name' => 'Bima Peserta', 'code' => 'GS-123456ABCDEF'],
            ['position' => 3, 'holder_name' => 'Citra Peserta', 'code' => 'GS-987654FEDCBA'],
        )->create();

        return $reservation->load('tickets');
    }

    public function test_reservation_code_opens_all_three_tickets_and_retains_full_access(): void
    {
        $reservation = $this->order();
        $response = $this->post(route('reservations.lookup.store'), ['code' => ' '.strtolower($reservation->code).' ', 'email' => ' BUYER@example.test '])
            ->assertOk()->assertViewIs('customer.reservations.result')->assertSee('Pembeli Privat');
        foreach ($reservation->tickets as $ticket) {
            $response->assertSee($ticket->holder_name)->assertSee($ticket->code);
        }
        $this->get(route('reservations.result'))->assertOk()->assertSee($reservation->code);
    }

    public function test_each_ticket_code_opens_only_its_holder_without_granting_reservation_or_payment_access(): void
    {
        $reservation = $this->order();
        foreach ($reservation->tickets as $ticket) {
            $this->flushSession();
            $response = $this->post(route('reservations.lookup.store'), ['code' => ' '.strtolower($ticket->code).' ', 'email' => ' BUYER@example.test '])
                ->assertOk()->assertViewIs('customer.reservations.ticket')->assertSee($ticket->holder_name)->assertSee($ticket->code)
                ->assertSee($reservation->schedule->title)->assertSee($reservation->schedule->location)->assertSee('WIB')
                ->assertSee('Terkonfirmasi')->assertSee('Salin kode tiket')->assertHeader('Cache-Control', 'no-store, private')
                ->assertDontSee('Pembeli Privat')->assertDontSee($reservation->buyer_email)->assertDontSee($reservation->buyer_whatsapp)
                ->assertDontSee($reservation->code)->assertDontSee('Unduh E-Ticket (PDF)')
                ->assertDontSee(route('reservations.tickets.download', $reservation), false);
            foreach ($reservation->tickets->except($ticket->id) as $other) {
                $response->assertDontSee($other->holder_name)->assertDontSee($other->code);
            }
            $this->assertNull(session('verified_reservations.'.$reservation->id));
            $this->assertNull(session('last_reservation_id'));
            $this->get(route('reservations.result'))->assertRedirectToRoute('reservations.lookup');
            $this->get(route('reservations.tickets.download', $reservation))->assertNotFound();
            $this->get(route('payments.show', $reservation))->assertNotFound();
            $this->post(route('payments.store', $reservation))->assertNotFound();
        }
    }

    public function test_unknown_code_wrong_email_and_another_buyers_ticket_have_the_same_public_error(): void
    {
        $reservation = $this->order();
        foreach ([[$reservation->tickets[0]->code, 'wrong@example.test'], ['GS-000000000000', $reservation->buyer_email],
            [$reservation->code, 'wrong@example.test']] as [$code, $email]) {
            $this->post(route('reservations.lookup.store'), compact('code', 'email'))
                ->assertUnprocessable()->assertSee('Data reservasi tidak ditemukan. Periksa kode dan email Anda.')
                ->assertDontSee($reservation->tickets[0]->holder_name)->assertDontSee('Pembeli Privat');
        }
        $this->assertNull(session('verified_reservations.'.$reservation->id));
    }

    public function test_ticket_codes_keep_existing_validation_rate_limits_and_do_not_work_as_url_credentials(): void
    {
        $reservation = $this->order();
        $ticket = $reservation->tickets[0];
        $this->get(route('reservations.lookup'))->assertOk()->assertSee('Kode reservasi atau kode tiket')->assertSee('Lupa kode reservasi?');
        $this->from(route('reservations.lookup'))->post(route('reservations.lookup.store'), ['code' => '', 'email' => 'invalid'])
            ->assertSessionHasErrors(['code', 'email']);
        $this->get(route('reservations.lookup', ['code' => $ticket->code, 'email' => $reservation->buyer_email]))
            ->assertOk()->assertDontSee($ticket->holder_name);
        foreach (range(1, 9) as $attempt) {
            $this->post(route('reservations.lookup.store'), ['code' => $ticket->code, 'email' => 'wrong@example.test'])->assertUnprocessable();
        }
        $this->post(route('reservations.lookup.store'), ['code' => $ticket->code, 'email' => $reservation->buyer_email])
            ->assertTooManyRequests()->assertDontSee($ticket->holder_name);
    }

    public function test_ticket_holder_and_schedule_text_are_escaped(): void
    {
        $reservation = $this->order();
        $unsafe = '<script>alert(1)</script>';
        $reservation->tickets[0]->update(['holder_name' => $unsafe]);
        $reservation->schedule->update(['title' => $unsafe, 'location' => $unsafe]);
        $this->post(route('reservations.lookup.store'), ['code' => $reservation->tickets[0]->code, 'email' => $reservation->buyer_email])
            ->assertOk()->assertSee($unsafe)->assertDontSee($unsafe, false);
    }
}
