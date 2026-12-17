<?php

namespace Tests\Feature;

use App\Jobs\SendReservationConfirmation;
use App\Mail\ReservationConfirmed;
use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\ReservationEmail;
use App\Models\ReservationTicket;
use App\Support\Payments;
use App\Support\ReservationMessaging;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ReservationEmailTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'array', 'reservation_mail.enabled' => true,
            'reservation_mail.sandbox_recipients' => ['budi@example.test'],
            'midtrans.client_key' => 'SB-Mid-client-synthetic-test', 'midtrans.server_key' => 'SB-Mid-server-synthetic-test',
            'midtrans.is_production' => false]);
    }

    private function payment(string $state = 'settlement'): PaymentAttempt
    {
        $this->freezeTime();
        $schedule = EventSchedule::factory()->published()->create(['date' => now('Asia/Jakarta')->addDay()->format('Y-m-d')]);
        $reservation = Reservation::factory()->for($schedule, 'schedule')->create(['buyer_email' => 'budi@example.test',
            'quantity' => 3, 'total' => 1050000, 'payment_hold' => true]);
        ReservationTicket::factory()->for($reservation)->count(3)->sequence(
            ['position' => 1, 'holder_name' => 'Peserta Rahasia Satu'], ['position' => 2], ['position' => 3]
        )->create();
        $payment = PaymentAttempt::factory()->for($reservation)->create(['amount' => 1050000]);
        Http::preventStrayRequests();
        Http::fake(['api.sandbox.midtrans.com/v2/*/status' => Http::response([
            'order_id' => $payment->order_id, 'gross_amount' => '1050000.00', 'currency' => 'IDR',
            'transaction_status' => $state, 'transaction_id' => 'synthetic-payment', 'payment_type' => 'bank_transfer',
        ])]);

        return $payment;
    }

    public function test_webhook_and_status_rechecks_only_queue_one_confirmation_after_tickets_are_committed(): void
    {
        Queue::fake([SendReservationConfirmation::class]);
        $payment = $this->payment();
        $notification = ['order_id' => $payment->order_id, 'gross_amount' => '1050000.00', 'status_code' => '200'];
        $notification['signature_key'] = hash('sha512', $payment->order_id.'2001050000.00'.config('midtrans.server_key'));

        $this->postJson(route('payments.webhook'), $notification)->assertOk();
        $this->postJson(route('payments.webhook'), $notification)->assertOk();
        $reservation = $payment->reservation->fresh();
        $this->withSession(['last_reservation_id' => $reservation->id, 'verified_reservations' => [$reservation->id => now()->addHour()->timestamp]])
            ->post(route('payments.check', $reservation))->assertRedirectToRoute('reservations.result');

        $this->assertSame('confirmed', $reservation->status);
        $this->assertSame(3, $reservation->tickets()->whereNotNull('code')->count());
        $this->assertDatabaseCount('reservation_emails', 1);
        Queue::assertPushed(SendReservationConfirmation::class, 1);
        Queue::assertPushed(SendReservationConfirmation::class, fn ($job): bool => $job->emailId === ReservationEmail::sole()->id);
    }

    public static function unpaidStates(): array
    {
        return ['pending' => ['pending'], 'declined' => ['deny'], 'unverified capture' => ['capture']];
    }

    #[DataProvider('unpaidStates')]
    public function test_unpaid_or_unverified_status_does_not_schedule_confirmation(string $state): void
    {
        Queue::fake([SendReservationConfirmation::class]);
        $payment = $this->payment($state);

        app(Payments::class)->reconcile($payment);

        $this->assertDatabaseCount('reservation_emails', 0);
        Queue::assertNothingPushed();
    }

    public function test_rollback_never_queues_mail_or_keeps_an_outbox_record(): void
    {
        Queue::fake([SendReservationConfirmation::class]);
        $payment = $this->payment();
        DB::beginTransaction();
        try {
            app(Payments::class)->reconcile($payment);
            Queue::assertNothingPushed();
        } finally {
            DB::rollBack();
        }

        $this->assertDatabaseCount('reservation_emails', 0);
        $this->assertSame(0, $payment->reservation->tickets()->whereNotNull('code')->count());
    }

    public function test_real_database_queue_has_one_job_and_retryable_failure_preserves_valid_tickets(): void
    {
        $payment = $this->payment();
        app(Payments::class)->reconcile($payment);
        $email = ReservationEmail::sole();
        $this->assertDatabaseCount('jobs', 1);
        $job = new SendReservationConfirmation($email->id);
        $mailManager = Mail::getFacadeRoot();
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('sensitive SMTP credentials and body'));

        try {
            $job->handle(app(ReservationMessaging::class));
            $this->fail('Delivery should fail.');
        } catch (RuntimeException $exception) {
            $this->assertStringNotContainsString('credentials', $exception->getMessage());
            $this->assertNull($exception->getPrevious());
        }
        $this->assertSame('confirmed', $payment->reservation->fresh()->status);
        $this->assertSame(3, $payment->reservation->tickets()->whereNotNull('code')->count());
        $this->assertSame('delivery_failed', $email->fresh()->problem);
        $job->failed(new RuntimeException('synthetic delivery failure'));
        $this->assertSame('failed', $email->fresh()->status);
        Mail::swap($mailManager);
        Mail::fake();

        $job->handle(app(ReservationMessaging::class));
        $job->handle(app(ReservationMessaging::class));
        Mail::assertSent(ReservationConfirmed::class, 1);
        Mail::assertSent(ReservationConfirmed::class, fn ($mail): bool => $mail->hasTo('budi@example.test'));
        $this->assertSame('sent', $email->fresh()->status);
    }

    public function test_configuration_and_recipient_allowlist_block_delivery_until_explicitly_enabled(): void
    {
        Queue::fake([SendReservationConfirmation::class]);
        $payment = $this->payment();
        config(['reservation_mail.enabled' => false]);
        app(Payments::class)->reconcile($payment);
        $email = ReservationEmail::sole();
        $this->assertSame('blocked', $email->status);
        Queue::assertNothingPushed();
        config(['reservation_mail.enabled' => true, 'reservation_mail.sandbox_recipients' => []]);
        $this->artisan('app:dispatch-reservation-mail')->assertSuccessful();
        Queue::assertNothingPushed();
        config(['reservation_mail.sandbox_recipients' => ['budi@example.test'], 'mail.default' => 'log']);
        $this->artisan('app:dispatch-reservation-mail')->assertSuccessful();
        Queue::assertNothingPushed();
        config(['mail.default' => 'array']);
        $this->artisan('app:dispatch-reservation-mail')->assertSuccessful();
        $this->artisan('app:dispatch-reservation-mail')->assertSuccessful();
        Queue::assertPushed(SendReservationConfirmation::class, 1);
    }

    public function test_verified_payment_needing_review_does_not_queue_a_confirmation(): void
    {
        Queue::fake([SendReservationConfirmation::class]);
        $payment = $this->payment();
        $payment->reservation->schedule->update(['capacity' => 2]);

        app(Payments::class)->reconcile($payment);

        $this->assertSame('review', $payment->fresh()->status);
        $this->assertDatabaseCount('reservation_emails', 0);
        Queue::assertNothingPushed();
    }

    public function test_outbox_storage_failure_does_not_roll_back_verified_payment_or_tickets(): void
    {
        Queue::fake([SendReservationConfirmation::class]);
        $payment = $this->payment();
        Event::listen('eloquent.creating: '.ReservationEmail::class, fn () => throw new RuntimeException('synthetic storage failure'));
        try {
            app(Payments::class)->reconcile($payment);
        } finally {
            Event::forget('eloquent.creating: '.ReservationEmail::class);
        }

        $this->assertSame('confirmed', $payment->reservation->fresh()->status);
        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame(3, $payment->reservation->tickets()->whereNotNull('code')->count());
        Queue::assertNothingPushed();
    }

    public function test_confirmation_contains_only_approved_summary_and_uses_configured_app_url(): void
    {
        config(['app.url' => 'http://localhost:8001']);
        $reservation = Reservation::factory()->create(['quantity' => 3, 'buyer_name' => 'Rahasia Pembeli', 'buyer_email' => 'private@example.test']);
        $reservation->schedule->update(['title' => '<script>alert(1)</script> Gala Budaya', 'date' => '2026-11-14', 'start_time' => '18:00', 'end_time' => '21:00']);
        $mail = new ReservationConfirmed($reservation->fresh());

        $mail->assertSeeInHtml($reservation->code)->assertSeeInText($reservation->code)
            ->assertSeeInText('WIB')->assertSeeInText('14 November 2026')->assertSeeInHtml('Cek Reservasi')
            ->assertDontSeeInHtml('<script>alert(1)</script>', false)->assertDontSeeInHtml('Rahasia Pembeli')
            ->assertDontSeeInHtml('private@example.test')->assertDontSeeInHtml('1050000');
        $this->assertSame('http://localhost:8001/cek-reservasi', $mail->lookupUrl);
    }
}
