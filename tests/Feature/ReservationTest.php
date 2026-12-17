<?php

namespace Tests\Feature;

use App\Models\EventSchedule;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Models\User;
use App\Support\ReserveSeats;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-08 10:00:00', 'Asia/Jakarta'));
    }

    public function test_guest_can_reserve_three_tickets_and_customer_and_admin_see_the_same_order(): void
    {
        $this->travelTo(now()->startOfSecond());
        $schedule = EventSchedule::factory()->published()->create();
        $token = $this->preview($schedule);
        $this->get('/reservasi/ringkasan/'.$token)->assertOk()->assertSee('1.050.000')->assertSee('Citra');

        $this->post('/reservasi/konfirmasi/'.$token, [...$this->confirmation($token), 'total' => 1, 'unit_price' => 1])
            ->assertRedirectToRoute('reservations.result');
        $reservation = Reservation::firstOrFail();

        $this->assertGuest();
        $this->assertSame(3, $reservation->quantity);
        $this->assertSame(350000, $reservation->unit_price);
        $this->assertSame(1050000, $reservation->total);
        $this->assertSame('budi@example.test', $reservation->buyer_email);
        $this->assertSame('+6281234567890', $reservation->buyer_whatsapp);
        $this->assertSame(['Budi', 'Anita', 'Citra'], $reservation->tickets->pluck('holder_name')->all());
        $this->assertSame(1800, (int) now()->diffInSeconds($reservation->expires_at));
        $this->assertMatchesRegularExpression('/^GS-[0-9]{4}-[A-F0-9]{16}$/', $reservation->code);
        $this->get('/reservasi/hasil')->assertOk()->assertSee($reservation->code)->assertSee('Menunggu Pembayaran')->assertSee('Kode tiket belum diterbitkan')->assertSee('Citra')->assertHeader('Cache-Control', 'no-store, private');

        $this->post('/cek-reservasi', ['code' => mb_strtolower($reservation->code), 'email' => 'BUDI@example.test'])
            ->assertOk()->assertSee($reservation->code)->assertSee('1.050.000')->assertSee('Citra');
        $this->actingAs(User::factory()->admin()->create())->get('/admin/reservasi/'.$reservation->id)
            ->assertOk()->assertSee($reservation->code)->assertSee('Citra')->assertSee('1.050.000')->assertSee('Baca saja');
    }

    public function test_posting_same_form_again_does_not_create_or_extend_a_reservation(): void
    {
        $this->freezeTime();
        $schedule = EventSchedule::factory()->published()->create();
        $token = $this->preview($schedule);
        $this->post('/reservasi/konfirmasi/'.$token, $this->confirmation($token))->assertRedirectToRoute('reservations.result');
        $reservation = Reservation::firstOrFail();
        $expiresAt = $reservation->expires_at->toIso8601String();

        $this->travel(31)->minutes();
        $this->post('/reservasi/konfirmasi/'.$token, $this->confirmation($token))->assertRedirectToRoute('reservations.result');
        $this->assertDatabaseCount('reservations', 1);
        $this->assertDatabaseCount('reservation_tickets', 3);
        $this->assertSame($expiresAt, $reservation->fresh()->expires_at->toIso8601String());
        $this->get('/reservasi/hasil')->assertOk()->assertSee('Kedaluwarsa');
    }

    public function test_price_change_requires_customer_to_review_and_confirm_new_total(): void
    {
        $schedule = EventSchedule::factory()->published()->create();
        $token = $this->preview($schedule);
        $schedule->update(['price' => 400000]);

        $this->post('/reservasi/konfirmasi/'.$token, $this->confirmation($token))->assertRedirectToRoute('reservations.summary', $token)->assertSessionHasErrors('price');
        $this->assertDatabaseCount('reservations', 0);
        $response = $this->get('/reservasi/ringkasan/'.$token)->assertOk()->assertSee('1.200.000');
        $response->assertSee('Harga tiket berubah');
        $this->post('/reservasi/konfirmasi/'.$token)->assertSessionHasErrors('confirm');
        $this->assertDatabaseCount('reservations', 0);
        $this->post('/reservasi/konfirmasi/'.$token, $this->confirmation($token))->assertRedirectToRoute('reservations.result');
        $this->assertSame(400000, Reservation::firstOrFail()->unit_price);
        $this->assertSame(1200000, Reservation::firstOrFail()->total);
    }

    public function test_holds_reduce_availability_and_expire_exactly_at_the_deadline(): void
    {
        $this->freezeTime();
        config(['reservations.hold_minutes' => 2]);
        $schedule = EventSchedule::factory()->published()->create(['capacity' => 3]);
        $token = $this->preview($schedule);
        $this->post('/reservasi/konfirmasi/'.$token, $this->confirmation($token))->assertRedirectToRoute('reservations.result');

        $this->assertSame(0, $schedule->fresh()->availableSeats());
        $this->get('/acara/'.$schedule->slug)->assertOk()->assertSee('Kuota Tidak Tersedia')->assertDontSee('Reservasi Sekarang');
        $this->travel(119)->seconds();
        $this->assertSame(0, $schedule->fresh()->availableSeats());
        $this->travel(1)->seconds();
        $this->assertSame(3, $schedule->fresh()->availableSeats());
        $this->get('/acara/'.$schedule->slug)->assertOk()->assertSee('Reservasi Sekarang');
        $this->get('/reservasi/hasil')->assertOk()->assertSee('Kedaluwarsa');
        $newToken = $this->preview($schedule);
        $this->post('/reservasi/konfirmasi/'.$newToken, $this->confirmation($newToken))->assertRedirectToRoute('reservations.result');
        $this->assertDatabaseCount('reservations', 2);
        $this->assertSame(0, $schedule->fresh()->availableSeats());
    }

    public function test_stale_confirmation_cannot_accept_a_new_price_without_a_fresh_summary(): void
    {
        $schedule = EventSchedule::factory()->published()->create();
        $token = $this->preview($schedule);
        $oldConfirmation = $this->confirmation($token);
        $schedule->update(['price' => 450000]);

        $this->post('/reservasi/konfirmasi/'.$token, $oldConfirmation)->assertSessionHasErrors('price');
        $this->post('/reservasi/konfirmasi/'.$token, $oldConfirmation)->assertSessionHasErrors('price');
        $this->assertDatabaseCount('reservations', 0);
        $this->get('/reservasi/ringkasan/'.$token)->assertOk()->assertSee('1.350.000');
        $this->post('/reservasi/konfirmasi/'.$token, $this->confirmation($token))->assertRedirectToRoute('reservations.result');
        $this->assertSame(1350000, Reservation::firstOrFail()->total);
    }

    public function test_saved_order_keeps_original_price_even_when_schedule_price_changes(): void
    {
        $schedule = EventSchedule::factory()->published()->create();
        $token = $this->preview($schedule);
        $this->post('/reservasi/konfirmasi/'.$token, $this->confirmation($token))->assertRedirectToRoute('reservations.result');
        $schedule->update(['price' => 500000]);

        $this->get('/reservasi/hasil')->assertOk()->assertSee('1.050.000')->assertSee('350.000')->assertDontSee('1.500.000');
        $this->assertSame(350000, Reservation::firstOrFail()->unit_price);
    }

    public function test_name_count_validation_is_visible_and_keeps_the_requested_ticket_fields(): void
    {
        $schedule = EventSchedule::factory()->published()->create();
        $url = '/acara/'.$schedule->slug.'/reservasi';
        $token = $this->get($url)->viewData('token');

        $this->from($url)->post($url.'/ringkasan', [...$this->input(), 'form_token' => $token, 'holders' => ['Budi']])
            ->assertSessionHasErrors(['holders' => 'Jumlah nama pemegang harus sama dengan jumlah tiket.']);
        $this->get($url)->assertOk()->assertSee('Jumlah nama pemegang harus sama dengan jumlah tiket.')
            ->assertSee('Pemegang tiket 3')->assertSee('value="Budi"', false);
    }

    public function test_new_hold_after_summary_can_make_requested_quantity_unavailable(): void
    {
        $schedule = EventSchedule::factory()->published()->create(['capacity' => 3]);
        $token = $this->preview($schedule);
        Reservation::factory()->for($schedule, 'schedule')->create(['quantity' => 1]);

        $this->post('/reservasi/konfirmasi/'.$token, $this->confirmation($token))->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('reservations', 1);
        $this->assertDatabaseCount('reservation_tickets', 0);
        $this->get('/reservasi/ringkasan/'.$token)->assertOk()->assertSee('Ubah Data / Jumlah')->assertSee('Kuota tidak cukup');
    }

    public function test_early_preview_rejects_insufficient_capacity_and_retains_input(): void
    {
        $schedule = EventSchedule::factory()->published()->create(['capacity' => 2]);
        $url = '/acara/'.$schedule->slug.'/reservasi';
        $token = $this->get($url)->viewData('token');

        $this->from($url)->post($url.'/ringkasan', [...$this->input(), 'form_token' => $token])
            ->assertRedirect($url)->assertSessionHasErrors('quantity');
        $this->get($url)->assertOk()->assertSee('Budi')->assertSee('Citra')->assertSee('value="3"', false);
        $this->assertDatabaseCount('reservations', 0);
    }

    public static function nonAcceptingStatuses(): array
    {
        return ['draft' => ['draft'], 'closed' => ['closed']];
    }

    #[DataProvider('nonAcceptingStatuses')]
    public function test_status_changed_after_summary_prevents_confirmation(string $status): void
    {
        $schedule = EventSchedule::factory()->published()->create();
        $token = $this->preview($schedule);
        $schedule->status = $status;
        $schedule->save();

        $this->post('/reservasi/konfirmasi/'.$token, $this->confirmation($token))->assertSessionHasErrors('reservation');
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_draft_form_is_hidden_and_closed_schedule_has_no_booking_form(): void
    {
        $draft = EventSchedule::factory()->create();
        $closed = EventSchedule::factory()->closed()->create();

        $this->get('/acara/'.$draft->slug.'/reservasi')->assertNotFound();
        $this->get('/acara/'.$closed->slug.'/reservasi')->assertOk()->assertSee('Pendaftaran Ditutup')->assertDontSee('Kontak Pembeli');
        $this->get('/acara/'.$closed->slug)->assertOk()->assertDontSee('Reservasi Sekarang');
    }

    public function test_random_or_other_sessions_form_tokens_cannot_create_or_reveal_orders(): void
    {
        $schedule = EventSchedule::factory()->published()->create();
        $token = $this->preview($schedule);
        $this->flushSession();

        $this->get('/reservasi/ringkasan/'.$token)->assertNotFound();
        $this->post('/reservasi/konfirmasi/'.$token, $this->confirmation($token))->assertNotFound();
        $this->get('/reservasi/hasil?code=GS-2611-ANY')->assertRedirectToRoute('reservations.lookup');
        $this->get('/cek-reservasi?code=GS-2611-ANY')->assertOk()->assertDontSee('Nama Pemegang Tiket');
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_result_requires_session_ownership_even_if_reservation_id_is_known(): void
    {
        $reservation = Reservation::factory()->create();

        $this->withSession(['last_reservation_id' => $reservation->id])->get('/reservasi/hasil')
            ->assertRedirectToRoute('reservations.lookup');
        $this->get('/reservasi/'.$reservation->code)->assertNotFound();
    }

    public function test_wrong_email_and_unknown_code_receive_the_same_generic_message(): void
    {
        $reservation = Reservation::factory()->create();
        $message = 'Data reservasi tidak ditemukan. Periksa kode dan email Anda.';

        $this->from('/cek-reservasi')->post('/cek-reservasi', ['code' => $reservation->code, 'email' => 'wrong@example.test'])
            ->assertUnprocessable()->assertSee($message);
        $this->from('/cek-reservasi')->post('/cek-reservasi', ['code' => 'GS-2611-UNKNOWN', 'email' => $reservation->buyer_email])
            ->assertUnprocessable()->assertSee($message);
    }

    public function test_lookup_is_rate_limited_without_disclosing_order_details(): void
    {
        $this->freezeTime();
        $reservation = Reservation::factory()->create();

        foreach (range(1, 10) as $attempt) {
            $this->post('/cek-reservasi', ['code' => $reservation->code, 'email' => 'wrong@example.test'])->assertUnprocessable();
        }
        $this->post('/cek-reservasi', ['code' => $reservation->code, 'email' => $reservation->buyer_email])
            ->assertTooManyRequests()->assertSee('Terlalu banyak pencarian')->assertDontSee($reservation->buyer_name);
        $this->travel(61)->seconds();
        $this->post('/cek-reservasi', ['code' => $reservation->code, 'email' => $reservation->buyer_email])->assertOk()->assertSee($reservation->code);
    }

    public function test_admin_filters_by_schedule_and_effective_expiry_and_cannot_write_reservations(): void
    {
        $this->freezeTime();
        $schedule = EventSchedule::factory()->published()->create();
        $active = Reservation::factory()->for($schedule, 'schedule')->create();
        $expired = Reservation::factory()->for($schedule, 'schedule')->expired()->create();
        $other = Reservation::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->get('/admin/reservasi?schedule_id='.$schedule->id.'&status=pending')
            ->assertRedirect(route('admin.schedules.show', [$schedule, 'status' => 'pending']).'#reservasi-acara');
        $this->get(route('admin.schedules.show', [$schedule, 'status' => 'pending']))
            ->assertOk()->assertSee($active->code)->assertDontSee($expired->code)->assertDontSee($other->code);
        $this->get(route('admin.schedules.show', [$schedule, 'status' => 'expired']))->assertOk()->assertSee($expired->code)->assertDontSee($active->code);
        $this->post('/admin/reservasi/'.$active->id, ['status' => 'paid'])->assertMethodNotAllowed();
        $this->assertSame('pending', $active->fresh()->status);
    }

    public function test_admin_cannot_lower_capacity_below_active_holds(): void
    {
        $this->freezeTime();
        $schedule = EventSchedule::factory()->published()->create(['capacity' => 5]);
        Reservation::factory()->for($schedule, 'schedule')->create(['quantity' => 3]);

        $this->actingAs(User::factory()->admin()->create())->put('/admin/jadwal-acara/'.$schedule->id, [
            'date' => '2026-11-23', 'start_time' => '18:30', 'end_time' => '21:30', 'location' => 'Ballroom',
            'price' => 350000, 'capacity' => 2, 'costs' => [],
        ])->assertSessionHasErrors('capacity');
        $this->assertSame(5, $schedule->fresh()->capacity);
        $this->travel(31)->minutes();
        $this->put('/admin/jadwal-acara/'.$schedule->id, [
            'date' => '2026-11-23', 'start_time' => '18:30', 'end_time' => '21:30', 'location' => 'Ballroom',
            'price' => 350000, 'capacity' => 2, 'costs' => [],
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, $schedule->fresh()->capacity);
    }

    public function test_reservation_and_all_ticket_details_roll_back_on_ticket_storage_failure(): void
    {
        $schedule = EventSchedule::factory()->published()->create();
        $token = $this->preview($schedule);
        $failure = new RuntimeException('Simulated ticket detail failure');
        Exceptions::fake();
        Event::listen('eloquent.creating: '.ReservationTicket::class, function () use ($failure): void {
            throw $failure;
        });

        try {
            $this->post('/reservasi/konfirmasi/'.$token, $this->confirmation($token))->assertStatus(500);
            $this->assertDatabaseCount('reservations', 0);
            $this->assertDatabaseCount('reservation_tickets', 0);
            $this->assertSame(80, $schedule->fresh()->availableSeats());
            Exceptions::assertReported(fn (RuntimeException $reported): bool => $reported === $failure);
        } finally {
            Event::forget('eloquent.creating: '.ReservationTicket::class);
        }
    }

    public function test_buyer_and_holder_names_are_escaped_in_summary_and_results(): void
    {
        $schedule = EventSchedule::factory()->published()->create();
        $dangerous = '<script>alert(1)</script>';
        $token = $this->preview($schedule, ['buyer_name' => $dangerous, 'holders' => [$dangerous, 'Anita', 'Citra']]);

        $this->get('/reservasi/ringkasan/'.$token)->assertOk()->assertSee($dangerous)->assertDontSee($dangerous, false);
        $this->post('/reservasi/konfirmasi/'.$token, $this->confirmation($token))->assertRedirectToRoute('reservations.result');
        $this->get('/reservasi/hasil')->assertOk()->assertSee($dangerous)->assertDontSee($dangerous, false);
    }

    public function test_reservation_routes_require_csrf_tokens(): void
    {
        $schedule = EventSchedule::factory()->published()->create();
        $token = $this->preview($schedule);
        $this->app['env'] = 'local';

        $this->post('/reservasi/konfirmasi/'.$token, $this->confirmation($token))->assertStatus(419);
        $this->post('/cek-reservasi', ['code' => 'GS-ANY', 'email' => 'x@example.test'])->assertStatus(419);
        $this->assertDatabaseCount('reservations', 0);
    }

    public static function invalidData(): array
    {
        return [
            'empty name' => [['buyer_name' => ''], 'buyer_name'],
            'invalid email' => [['buyer_email' => 'bad-email'], 'buyer_email'],
            'long name' => [['buyer_name' => str_repeat('a', 151)], 'buyer_name'],
            'invalid whatsapp' => [['buyer_whatsapp' => 'telephone'], 'buyer_whatsapp'],
            'short whatsapp' => [['buyer_whatsapp' => '1234'], 'buyer_whatsapp'],
            'zero tickets' => [['quantity' => 0], 'quantity'],
            'fractional tickets' => [['quantity' => '2.5'], 'quantity'],
            'too many tickets' => [['quantity' => 21], 'quantity'],
            'fewer names' => [['holders' => ['Budi']], 'holders'],
            'more names' => [['holders' => ['A', 'B', 'C', 'D']], 'holders'],
            'empty holder' => [['holders' => ['Budi', '', 'Citra']], 'holders.1'],
            'long holder' => [['holders' => ['Budi', str_repeat('a', 151), 'Citra']], 'holders.1'],
            'holders not list' => [['holders' => ['someone' => 'Budi']], 'holders'],
            'holder not string' => [['holders' => ['Budi', ['bad'], 'Citra']], 'holders.1'],
        ];
    }

    #[DataProvider('invalidData')]
    public function test_invalid_reservation_data_is_rejected(array $overrides, string $field): void
    {
        $schedule = EventSchedule::factory()->published()->create();
        $url = '/acara/'.$schedule->slug.'/reservasi';
        $token = $this->get($url)->viewData('token');

        $this->from($url)->post($url.'/ringkasan', [...$this->input(), ...$overrides, 'form_token' => $token])->assertSessionHasErrors($field);
        $this->assertDatabaseCount('reservations', 0);
        $this->assertDatabaseCount('reservation_tickets', 0);
    }

    public static function adminPaths(): array
    {
        return ['list' => ['/admin/reservasi'], 'detail' => ['/admin/reservasi/{id}']];
    }

    #[DataProvider('adminPaths')]
    public function test_guests_are_redirected_from_admin_reservation_pages(string $path): void
    {
        $reservation = Reservation::factory()->create();

        $this->get(str_replace('{id}', $reservation->id, $path))->assertRedirectToRoute('admin.login');
    }

    #[DataProvider('adminPaths')]
    public function test_non_admins_cannot_view_reservation_monitoring(string $path): void
    {
        $reservation = Reservation::factory()->create();

        $this->actingAs(User::factory()->create())->get(str_replace('{id}', $reservation->id, $path))->assertForbidden();
    }

    public function test_service_rejects_idempotency_token_owned_by_another_session(): void
    {
        $schedule = EventSchedule::factory()->published()->create();
        $reservation = Reservation::factory()->for($schedule, 'schedule')->create();

        $this->expectException(ValidationException::class);
        app(ReserveSeats::class)->confirm($schedule->id, [...$this->input(), 'buyer_whatsapp' => '+6281234567890'], 350000, $reservation->form_token, hash('sha256', 'another-owner'));
    }

    private function confirmation(string $token): array
    {
        return ['confirm' => 1, 'quote_token' => session('reservation_forms.'.$token.'.quote_token')];
    }

    private function input(): array
    {
        return [
            'buyer_name' => 'Budi Santoso', 'buyer_email' => 'BUDI@example.test', 'buyer_whatsapp' => '+62 812-3456-7890',
            'quantity' => 3, 'holders' => ['Budi', 'Anita', 'Citra'],
        ];
    }

    private function preview(EventSchedule $schedule, array $overrides = []): string
    {
        $data = [...$this->input(), ...$overrides];
        $url = '/acara/'.$schedule->slug.'/reservasi';
        $response = $this->get($url.'?quantity='.$data['quantity'])->assertOk();
        $token = $response->viewData('token');
        $this->from($url)->post($url.'/ringkasan', [...$data, 'form_token' => $token])->assertRedirectToRoute('reservations.summary', $token)->assertSessionHasNoErrors();

        return $token;
    }
}
