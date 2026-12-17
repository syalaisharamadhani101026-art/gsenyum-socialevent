<?php

namespace Tests\Feature;

use App\Jobs\SendReservationRecovery;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Support\ReservationRecoveryAccess;
use App\Support\ReservationTicketPdf;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReservationTicketPdfTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function paidOrder(): Reservation
    {
        $reservation = Reservation::factory()->create(['status' => 'confirmed', 'paid_at' => now(), 'quantity' => 3, 'total' => 1050000]);
        ReservationTicket::factory()->for($reservation)->count(3)->sequence(
            ['position' => 1, 'holder_name' => 'Ayu Peserta', 'code' => 'GS-A1B2C3D4E5F6'],
            ['position' => 2, 'holder_name' => 'Bima Peserta', 'code' => 'GS-123456ABCDEF'],
            ['position' => 3, 'holder_name' => 'Citra Peserta', 'code' => 'GS-987654FEDCBA'],
        )->create();
        PaymentAttempt::factory()->for($reservation)->create(['amount' => 1050000, 'status' => 'success',
            'paid_at' => now(), 'verified_at' => now(), 'provider_status' => 'settlement']);

        return $reservation;
    }

    private function grant(Reservation $reservation): void
    {
        $this->withSession(['last_reservation_id' => $reservation->id, 'verified_reservations' => [$reservation->id => now()->addHour()->timestamp]]);
    }

    public function test_full_lookup_downloads_a_private_pdf_attachment_with_all_three_holders_and_local_logo(): void
    {
        Http::preventStrayRequests();
        $reservation = $this->paidOrder();
        $url = route('reservations.tickets.download', $reservation);
        $this->post(route('reservations.lookup.store'), ['code' => $reservation->code, 'email' => $reservation->buyer_email])
            ->assertOk()->assertSee('Unduh E-Ticket (PDF)')->assertSee($url, false)->assertSee('Salin kode reservasi');
        $response = $this->get($url)->assertOk()->assertDownload('E-Ticket-Grand-Senyum-'.$reservation->code.'.pdf')
            ->assertHeader('Content-Type', 'application/pdf')->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Referrer-Policy', 'no-referrer');
        $contents = $response->streamedContent();
        $this->assertStringStartsWith('%PDF-', $contents);
        $this->assertStringContainsString('/Subtype /Image', $contents);
        $this->assertStringContainsString('/BaseFont /', $contents);
        $this->assertStringContainsString('%%EOF', $contents);
        $this->preview('three-tickets.pdf', $contents);
        $html = view('customer.reservations.pdf', ['reservation' => $reservation->load(['schedule', 'tickets']), 'sandbox' => true, 'logo' => 'data:image/jpeg;base64,'])->render();
        foreach ($reservation->tickets as $ticket) {
            $this->assertStringContainsString($ticket->holder_name, $html);
            $this->assertStringContainsString($ticket->code, $html);
        }
        $this->assertStringContainsString('Sandbox / Demo', $html);
        $this->assertStringNotContainsString($reservation->buyer_email, $html);
        Http::assertNothingSent();
    }

    public function test_backend_payment_verification_issues_tickets_and_enables_full_pdf_download(): void
    {
        config(['midtrans.client_key' => 'SB-Mid-client-synthetic-test', 'midtrans.server_key' => 'SB-Mid-server-synthetic-test',
            'midtrans.is_production' => false, 'reservation_mail.enabled' => false]);
        Http::preventStrayRequests();
        $reservation = Reservation::factory()->create(['quantity' => 3, 'total' => 1050000, 'payment_hold' => true]);
        ReservationTicket::factory()->for($reservation)->count(3)->sequence(
            ['position' => 1, 'holder_name' => 'Ayu'], ['position' => 2, 'holder_name' => 'Bima'], ['position' => 3, 'holder_name' => 'Citra'],
        )->create();
        $payment = PaymentAttempt::factory()->for($reservation)->create(['amount' => 1050000]);
        $statusUrl = 'https://api.sandbox.midtrans.com/v2/'.$payment->order_id.'/status';
        Http::fake([$statusUrl => Http::response([
            'order_id' => $payment->order_id, 'gross_amount' => '1050000.00', 'currency' => 'IDR',
            'transaction_status' => 'settlement', 'transaction_id' => 'synthetic-pdf-payment', 'payment_type' => 'bank_transfer',
        ])]);
        $this->grant($reservation);
        $this->get(route('reservations.tickets.download', $reservation))->assertNotFound();
        $this->post(route('payments.check', $reservation))->assertRedirectToRoute('reservations.result');
        $this->assertSame('confirmed', $reservation->fresh()->status);
        $this->assertSame(3, $reservation->tickets()->whereNotNull('code')->count());
        $this->get(route('reservations.tickets.download', $reservation))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        Http::assertSentCount(1);
    }

    public function test_twenty_long_holder_names_render_on_multiple_a4_pages_with_no_missing_tickets(): void
    {
        $reservation = $this->paidOrder();
        $reservation->tickets()->delete();
        $reservation->forceFill(['quantity' => 20, 'total' => 7000000])->save();
        $reservation->payments()->update(['amount' => 7000000]);
        foreach (range(1, 20) as $position) {
            ReservationTicket::factory()->for($reservation)->create(['position' => $position,
                'holder_name' => $position === 1 ? str_repeat('A', 150) : 'Peserta '.$position.' '.str_repeat('Nama Panjang ', 10),
                'code' => 'GS-'.str_pad((string) $position, 12, '0', STR_PAD_LEFT)]);
        }
        $reservation->load(['schedule', 'tickets', 'payments']);
        $contents = app(ReservationTicketPdf::class)->render($reservation);
        $this->assertStringStartsWith('%PDF-', $contents);
        preg_match_all('~/Type\s*/Page\b~', $contents, $pages);
        $this->assertGreaterThanOrEqual(2, count($pages[0]));
        $this->preview('twenty-long-names.pdf', $contents);
        $this->assertSame(20, $reservation->tickets->count());
    }

    private function preview(string $filename, string $contents): void
    {
        $directory = getenv('ETICKET_PREVIEW_DIRECTORY');
        if (is_string($directory) && $directory !== '') {
            file_put_contents($directory.DIRECTORY_SEPARATOR.$filename, $contents);
        }
    }

    public function test_download_rechecks_full_access_for_other_session_changed_id_and_expired_grant(): void
    {
        $this->freezeTime();
        $reservation = $this->paidOrder();
        $other = Reservation::factory()->create();
        $this->get(route('reservations.tickets.download', $reservation))->assertNotFound();
        $this->grant($reservation);
        $this->get(route('reservations.tickets.download', $other))->assertNotFound();
        $this->travel(1)->hours();
        $this->get(route('reservations.tickets.download', $reservation))->assertNotFound();
        $this->assertSame('confirmed', $reservation->fresh()->status);
    }

    public function test_original_owner_and_valid_email_recovery_can_download_without_new_payment_or_email(): void
    {
        Http::preventStrayRequests();
        $reservation = $this->paidOrder();
        $reservation->forceFill(['owner_hash' => hash('sha256', 'test-owner')])->save();
        $this->withSession(['reservation_owner' => 'test-owner'])->get(route('reservations.tickets.download', $reservation))->assertOk();
        $this->flushSession();
        Queue::fake([SendReservationRecovery::class]);
        Mail::fake();
        config(['reservation_mail.enabled' => true, 'mail.default' => 'array', 'reservation_mail.sandbox_recipients' => [$reservation->buyer_email]]);
        $this->post(route('reservations.recovery.store'), ['email' => $reservation->buyer_email])->assertOk();
        $job = Queue::pushed(SendReservationRecovery::class)->sole();
        $job->handle(app(ReservationRecoveryAccess::class));
        $this->post(route('reservations.recovery.consume'), ['token' => $job->token])->assertRedirectToRoute('reservations.result');
        $this->get(route('reservations.result'))->assertOk()->assertSee('Unduh E-Ticket (PDF)');
        $this->get(route('reservations.tickets.download', $reservation))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        Mail::assertSentCount(1);
        Queue::assertPushed(SendReservationRecovery::class, 1);
        Http::assertNothingSent();
        $this->assertDatabaseCount('payment_attempts', 1);
    }

    public static function unavailableOrders(): array
    {
        return [
            'unpaid' => ['pending'], 'failed payment' => ['failed'], 'expired' => ['expired'],
            'review' => ['review'], 'no tickets' => ['empty'], 'partial codes' => ['partial'],
            'unverified backend' => ['unverified'], 'missing payment' => ['no_payment'],
            'wrong amount' => ['amount'], 'released seats' => ['released'],
        ];
    }

    #[DataProvider('unavailableOrders')]
    public function test_unavailable_order_has_no_download_button_and_rejects_direct_pdf_access(string $condition): void
    {
        $reservation = $this->paidOrder();
        match ($condition) {
            'pending', 'expired', 'review' => $reservation->forceFill(['status' => $condition, 'paid_at' => null])->save(),
            'failed' => $reservation->payments()->update(['status' => 'failed']),
            'empty' => $reservation->tickets()->delete(),
            'partial' => $reservation->tickets()->first()->forceFill(['code' => null])->save(),
            'unverified' => $reservation->payments()->update(['verified_at' => null]),
            'no_payment' => $reservation->payments()->delete(),
            'amount' => $reservation->payments()->update(['amount' => 1]),
            'released' => $reservation->forceFill(['seat_released_at' => now()])->save(),
        };
        $this->grant($reservation);
        $this->get(route('reservations.result'))->assertOk()->assertDontSee('Unduh E-Ticket (PDF)');
        $this->get(route('reservations.tickets.download', $reservation))->assertNotFound();
    }

    public function test_download_reads_current_server_state_instead_of_trusting_the_visible_button(): void
    {
        $reservation = $this->paidOrder();
        $this->grant($reservation);
        $this->get(route('reservations.result'))->assertOk()->assertSee('Unduh E-Ticket (PDF)');
        $reservation->payments()->update(['status' => 'review']);
        $this->get(route('reservations.tickets.download', $reservation))->assertNotFound();
    }

    public function test_pdf_template_escapes_names_and_omits_sandbox_label_for_operational_payment(): void
    {
        $reservation = $this->paidOrder();
        $unsafe = '<img src="https://example.test/private">';
        $reservation->tickets()->first()->update(['holder_name' => $unsafe]);
        $html = view('customer.reservations.pdf', ['reservation' => $reservation->load(['schedule', 'tickets']), 'sandbox' => false, 'logo' => ''])->render();
        $this->assertStringContainsString(e($unsafe), $html);
        $this->assertStringNotContainsString($unsafe, $html);
        $this->assertStringNotContainsString('Sandbox / Demo', $html);
    }
}
