<?php

namespace Tests\Feature;

use App\Jobs\SendReservationRecovery;
use App\Mail\ReservationRecoveryLink;
use App\Models\Reservation;
use App\Models\ReservationRecovery;
use App\Support\ReservationRecoveryAccess;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class ReservationRecoveryTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-09 10:00:00', 'Asia/Jakarta'));
        config(['mail.default' => 'array', 'reservation_mail.enabled' => true,
            'reservation_mail.sandbox_recipients' => ['buyer@example.test'], 'app.url' => 'http://localhost:8001']);
    }

    private function issue(string $email = 'buyer@example.test'): SendReservationRecovery
    {
        $this->post('/lupa-kode-reservasi', ['email' => $email])->assertOk()->assertSee(ReservationRecoveryAccess::RESPONSE)
            ->assertHeader('Cache-Control', 'no-store, private');

        return Queue::pushed(SendReservationRecovery::class)->last();
    }

    public function test_one_order_recovers_via_single_use_post_without_get_consuming_or_disclosing_order(): void
    {
        Mail::fake();
        Queue::fake([SendReservationRecovery::class]);
        $reservation = Reservation::factory()->create(['buyer_email' => 'buyer@example.test']);
        $other = Reservation::factory()->create(['buyer_email' => 'other@example.test']);
        $job = $this->issue('BUYER@example.test');
        $record = ReservationRecovery::sole();
        $this->assertSame(hash('sha256', $job->token), $record->token_hash);
        $this->assertSame(now()->addMinutes(15)->timestamp, $record->expires_at->timestamp);
        $job->handle(app(ReservationRecoveryAccess::class));
        Mail::assertSent(ReservationRecoveryLink::class, fn ($mail): bool => $mail->hasTo($reservation->buyer_email));
        foreach ([1, 2] as $visit) {
            $this->get('/pulihkan-reservasi/'.$job->token)->assertOk()->assertSee('Konfirmasi Pemulihan')
                ->assertDontSee($reservation->code)->assertDontSee($reservation->buyer_email)->assertHeader('Referrer-Policy', 'no-referrer');
        }
        $this->assertNull($record->fresh()->consumed_at);
        $this->assertNull(session('verified_reservations.'.$reservation->id));

        $this->post('/pulihkan-reservasi', ['token' => $job->token])->assertRedirectToRoute('reservations.result');

        $this->assertNotNull($record->fresh()->consumed_at);
        $this->get('/reservasi/hasil')->assertOk()->assertSee($reservation->code)->assertDontSee($other->code);
        $this->assertNull(session('verified_reservations.'.$other->id));
        $this->post('/pulihkan-reservasi', ['token' => $job->token])->assertGone()->assertSee('Minta Tautan Baru');
        $this->get('/pulihkan-reservasi/'.$job->token)->assertGone();
    }

    public function test_matching_and_missing_emails_have_same_public_response_and_both_schedule_private_processing(): void
    {
        Mail::fake();
        Queue::fake([SendReservationRecovery::class]);
        $reservation = Reservation::factory()->create(['buyer_email' => 'buyer@example.test']);
        $existing = $this->issue();
        $missing = $this->issue('missing@example.test');
        $existing->handle(app(ReservationRecoveryAccess::class));
        $missing->handle(app(ReservationRecoveryAccess::class));

        Queue::assertPushed(SendReservationRecovery::class, 2);
        Mail::assertSent(ReservationRecoveryLink::class, 1);
        $this->assertDatabaseCount('reservation_recoveries', 2);
        $this->assertDatabaseCount('recovery_reservations', 1);
        $this->get('/lupa-kode-reservasi')->assertOk()->assertDontSee($reservation->code)->assertDontSee($reservation->buyer_email);
    }

    public function test_multiple_orders_offer_only_original_email_scope_and_cannot_select_another_order(): void
    {
        Mail::fake();
        Queue::fake([SendReservationRecovery::class]);
        $orders = Reservation::factory()->count(2)->create(['buyer_email' => 'buyer@example.test']);
        $other = Reservation::factory()->create();
        $job = $this->issue();
        $job->handle(app(ReservationRecoveryAccess::class));
        $later = Reservation::factory()->create(['buyer_email' => 'buyer@example.test']);

        $this->post('/pulihkan-reservasi', ['token' => $job->token])->assertRedirectToRoute('reservations.recovery.choices');

        $this->get('/reservasi/pilihan-pemulihan')->assertOk()->assertViewHas('reservations', fn ($items): bool => $items->total() === 2)
            ->assertSee($orders[0]->schedule->title)->assertDontSee($other->code)->assertDontSee($later->code);
        $this->post('/reservasi/pilihan-pemulihan', ['reservation_id' => $other->id])->assertNotFound();
        $this->post('/reservasi/pilihan-pemulihan', ['reservation_id' => $later->id])->assertNotFound();
        $this->post('/reservasi/pilihan-pemulihan', ['reservation_id' => $orders[0]->id])->assertRedirectToRoute('reservations.result');
        $this->get('/reservasi/hasil')->assertOk()->assertSee($orders[0]->code)->assertDontSee($other->code);
        $this->travel(1)->hours();
        $this->get('/reservasi/pilihan-pemulihan')->assertRedirectToRoute('reservations.recovery.create');
        $this->get('/reservasi/hasil')->assertRedirectToRoute('reservations.lookup');
        Mail::assertSent(ReservationRecoveryLink::class, 1);
    }

    public function test_token_expires_exactly_after_fifteen_minutes_and_new_link_can_be_requested(): void
    {
        Mail::fake();
        Queue::fake([SendReservationRecovery::class]);
        Reservation::factory()->create(['buyer_email' => 'buyer@example.test']);
        $job = $this->issue();
        $job->handle(app(ReservationRecoveryAccess::class));
        $this->travel(15)->minutes();

        $this->get('/pulihkan-reservasi/'.$job->token)->assertGone()->assertSee('Minta Tautan Baru');
        $this->post('/pulihkan-reservasi', ['token' => $job->token])->assertGone();
        $fresh = $this->issue();
        $this->assertNotSame($job->token, $fresh->token);
        $fresh->handle(app(ReservationRecoveryAccess::class));
        $this->post('/pulihkan-reservasi', ['token' => $fresh->token])->assertRedirectToRoute('reservations.result');
        Mail::assertSent(ReservationRecoveryLink::class, 2);
    }

    public function test_changing_buyer_email_before_redemption_cannot_grant_access(): void
    {
        Mail::fake();
        Queue::fake([SendReservationRecovery::class]);
        $reservation = Reservation::factory()->create(['buyer_email' => 'buyer@example.test']);
        $job = $this->issue();
        $job->handle(app(ReservationRecoveryAccess::class));
        $reservation->update(['buyer_email' => 'different@example.test']);

        $this->post('/pulihkan-reservasi', ['token' => $job->token])->assertGone();

        $this->assertNull(session('verified_reservations.'.$reservation->id));
        Mail::assertSent(ReservationRecoveryLink::class, 1);
    }

    public function test_token_and_email_are_encrypted_in_the_database_queue_payload_and_mail_url_has_no_identity(): void
    {
        $this->post('/lupa-kode-reservasi', ['email' => 'buyer@example.test'])->assertOk();

        $payload = DB::table('jobs')->sole()->payload;
        $data = json_decode($payload, true, flags: JSON_THROW_ON_ERROR)['data'];
        $this->assertStringNotContainsString('buyer@example.test', $payload);
        $this->assertStringNotContainsString('SendReservationRecovery":', $payload);
        $job = unserialize(decrypt($data['command']));
        $this->assertInstanceOf(SendReservationRecovery::class, $job);
        $this->assertStringNotContainsString($job->token, $payload);
        $mail = new ReservationRecoveryLink($job->token);
        $this->assertSame('http://localhost:8001/pulihkan-reservasi/'.$job->token, $mail->recoveryUrl);
        $mail->assertSeeInText('15 menit')->assertDontSeeInHtml('buyer@example.test');
    }

    public function test_recovery_mail_failure_is_sanitized_and_retry_reuses_the_same_token(): void
    {
        Queue::fake([SendReservationRecovery::class]);
        $reservation = Reservation::factory()->create(['buyer_email' => 'buyer@example.test']);
        $job = $this->issue();
        $mailManager = Mail::getFacadeRoot();
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('sensitive SMTP credentials and body'));
        try {
            $job->handle(app(ReservationRecoveryAccess::class));
            $this->fail('Delivery should fail.');
        } catch (RuntimeException $exception) {
            $this->assertStringNotContainsString('sensitive', $exception->getMessage());
            $this->assertNull($exception->getPrevious());
        }
        $job->failed(new RuntimeException('synthetic delivery failure'));
        $this->assertSame('delivery_failed', ReservationRecovery::sole()->problem);
        $this->assertSame('pending', $reservation->fresh()->status);
        Mail::swap($mailManager);
        Mail::fake();

        $job->handle(app(ReservationRecoveryAccess::class));
        $job->handle(app(ReservationRecoveryAccess::class));

        Mail::assertSent(ReservationRecoveryLink::class, 1);
        $this->assertSame(hash('sha256', $job->token), ReservationRecovery::sole()->token_hash);
    }

    public function test_recovery_requests_are_limited_by_email_across_ips_and_by_ip_across_emails(): void
    {
        Queue::fake([SendReservationRecovery::class]);
        foreach (range(1, 3) as $attempt) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.'.$attempt])->post('/lupa-kode-reservasi', ['email' => 'Buyer@example.test'])->assertOk();
        }
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.99'])->post('/lupa-kode-reservasi', ['email' => 'BUYER@example.test'])->assertTooManyRequests();
        foreach (range(1, 5) as $attempt) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])->post('/lupa-kode-reservasi', ['email' => 'different'.$attempt.'@example.test'])->assertOk();
        }
        $this->post('/lupa-kode-reservasi', ['email' => 'different6@example.test'])->assertTooManyRequests();
        Queue::assertPushed(SendReservationRecovery::class, 8);
    }

    public function test_validation_unknown_tokens_and_csrf_never_grant_access(): void
    {
        Queue::fake([SendReservationRecovery::class]);
        $this->from('/lupa-kode-reservasi')->post('/lupa-kode-reservasi', ['email' => 'invalid'])->assertSessionHasErrors('email');
        $this->post('/pulihkan-reservasi', ['token' => str_repeat('0', 64)])->assertGone();
        $this->post('/pulihkan-reservasi', ['token' => ['unexpected']])->assertGone();
        $this->get('/pulihkan-reservasi/'.str_repeat('0', 64))->assertGone();
        $this->get('/reservasi/pilihan-pemulihan')->assertRedirectToRoute('reservations.recovery.create');
        $this->app['env'] = 'local';
        $this->post('/lupa-kode-reservasi', ['email' => 'buyer@example.test'])->assertStatus(419);
        $this->post('/pulihkan-reservasi', ['token' => str_repeat('0', 64)])->assertStatus(419);
        Queue::assertNothingPushed();
    }
}
