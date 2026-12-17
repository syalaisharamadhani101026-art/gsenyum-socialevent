<?php

namespace Tests\Feature;

use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\User;
use App\Support\Payments;
use App\Support\ReserveSeats;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPaymentCancellationTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['midtrans.client_key' => 'SB-Mid-client-synthetic-cancellation', 'midtrans.server_key' => 'SB-Mid-server-synthetic-cancellation',
            'midtrans.is_production' => false, 'reservation_mail.enabled' => false]);
    }

    private function attempt(bool $expired = true): PaymentAttempt
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-10 12:00:00', 'Asia/Jakarta'));
        $schedule = EventSchedule::factory()->published()->create(['date' => '2026-11-20', 'capacity' => 3, 'price' => 100000]);
        $reservation = app(ReserveSeats::class)->confirm($schedule->id, [
            'buyer_name' => 'Pembeli Sintetis', 'buyer_email' => 'buyer@example.test', 'buyer_whatsapp' => '081234567890',
            'quantity' => 3, 'holders' => ['Ayu', 'Bima', 'Citra'],
        ], 100000, (string) Str::uuid(), hash('sha256', 'synthetic-owner'));
        $reservation->forceFill(['payment_hold' => true, 'expires_at' => $expired ? now()->subSeconds(30) : now()->addMinutes(30)])->save();

        return PaymentAttempt::factory()->for($reservation)->create(['amount' => 300000, 'snap_token' => 'synthetic-cancellation-token',
            'page_expires_at' => $expired ? now()->subMinute() : now()->addMinutes(29)]);
    }

    private function data(PaymentAttempt $payment, string $state): array
    {
        return ['order_id' => $payment->order_id, 'gross_amount' => '300000.00', 'currency' => 'IDR', 'transaction_status' => $state,
            'transaction_id' => 'synthetic-'.$payment->id, 'payment_type' => 'bank_transfer', 'fraud_status' => 'accept'];
    }

    private function submit(PaymentAttempt $payment): TestResponse
    {
        return $this->actingAs(User::factory()->admin()->create())->from(route('admin.payments.index'))
            ->post(route('admin.payments.cancel', $payment), ['confirm' => 1])->assertRedirectToRoute('admin.payments.index');
    }

    public function test_confirmed_expiry_releases_once_keeps_records_and_audits_the_admin_action(): void
    {
        $payment = $this->attempt();
        Log::spy();
        Http::preventStrayRequests();
        $reads = 0;
        Http::fake([
            'api.sandbox.midtrans.com/v2/*/status' => function () use ($payment, &$reads) {
                return Http::response($this->data($payment, ++$reads === 1 ? 'pending' : 'expire'));
            },
            'api.sandbox.midtrans.com/v2/*/expire' => Http::response(['status_code' => '407']),
        ]);
        $this->submit($payment);
        $order = $payment->reservation->fresh();
        $this->assertSame('expired', $order->status);
        $this->assertFalse($order->payment_hold);
        $this->assertSame(3, $order->schedule->availableSeats());
        $released = $order->seat_released_at->toIso8601String();
        $this->assertSame('failed', $payment->fresh()->listingStatus());
        $this->assertSame('expire', $payment->fresh()->provider_status);
        $this->assertDatabaseCount('reservation_tickets', 3);
        $this->assertDatabaseCount('payment_attempts', 1);
        $this->submit($payment);
        Http::assertSentCount(3);
        $this->travel(1)->minutes();
        $this->post(route('admin.payments.check', $payment))->assertRedirect();
        $this->assertSame($released, $order->fresh()->seat_released_at->toIso8601String());
        Http::assertSentCount(4);
        Log::shouldHaveReceived('info')->with('Admin payment action.', \Mockery::on(fn (array $context): bool => $context['action'] === 'cancel'
            && $context['payment_attempt_id'] === $payment->id && $context['result'] === 'failed' && isset($context['admin_id'], $context['at'])))->atLeast()->once();
    }

    public static function uncertainResponses(): array
    {
        return [['404'], ['status_timeout'], ['expire_timeout'], ['snap_timeout'], ['invalid_amount'], ['pending'], ['method_cancel']];
    }

    #[DataProvider('uncertainResponses')]
    public function test_ambiguous_results_keep_seats_and_do_not_leak_provider_secrets(string $case): void
    {
        $payment = $this->attempt();
        Http::preventStrayRequests();
        Http::fake([
            'api.sandbox.midtrans.com/v2/*/status' => function () use ($payment, $case) {
                if ($case === 'status_timeout') {
                    throw new ConnectionException('sensitive secret raw provider URL');
                }
                if (in_array($case, ['404', 'snap_timeout'], true)) {
                    return Http::response(['status_code' => '404'], 404);
                }

                return Http::response([...$this->data($payment, $case === 'method_cancel' ? 'cancel' : 'pending'), ...($case === 'invalid_amount' ? ['gross_amount' => '1.00'] : [])]);
            },
            'api.sandbox.midtrans.com/v2/*/expire' => function () use ($case) {
                if ($case === 'expire_timeout') {
                    throw new ConnectionException('sensitive secret');
                }

                return Http::response(['status_code' => '412']);
            },
            'app.sandbox.midtrans.com/snap/v1/transactions/*/cancel' => function () use ($case) {
                if ($case === 'snap_timeout') {
                    throw new ConnectionException('sensitive token');
                }

                return Http::response(['error_messages' => ['token not found']], 404);
            },
        ]);
        $this->submit($payment)->assertSessionHas('status', fn (string $message): bool => ! str_contains($message, 'sensitive'));
        $this->assertSame('uncertain', $payment->fresh()->listingStatus());
        $this->assertNull($payment->fresh()->closed_at);
        $this->assertTrue($payment->reservation->fresh()->payment_hold);
        $this->assertNull($payment->reservation->fresh()->seat_released_at);
        $this->assertSame(0, $payment->reservation->schedule->availableSeats());
        $this->assertDatabaseCount('journal_entries', 0);
    }

    public static function snapConfirmations(): array
    {
        return [[200, ['canceled_at' => '2026-11-10T05:00:00.000Z']], [400, ['error_messages' => ['token already canceled']]]];
    }

    #[DataProvider('snapConfirmations')]
    public function test_explicit_snap_cancellation_and_independent_no_transaction_response_can_release(int $httpStatus, array $response): void
    {
        $payment = $this->attempt();
        Http::preventStrayRequests();
        Http::fake([
            'api.sandbox.midtrans.com/v2/*/status' => Http::response(['status_code' => '404'], 404),
            'app.sandbox.midtrans.com/snap/v1/transactions/*/cancel' => Http::response($response, $httpStatus),
        ]);
        $this->submit($payment);
        $this->assertSame('snap_cancelled', $payment->fresh()->provider_status);
        $this->assertNotNull($payment->fresh()->closed_at);
        $this->assertSame('failed', $payment->fresh()->listingStatus());
        $this->assertSame(3, $payment->reservation->schedule->availableSeats());
        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/snap/') && $request->hasHeader('Authorization', config('midtrans.server_key')));
        Http::assertSentCount(3);
    }

    public function test_latest_success_is_confirmed_instead_of_cancelled_and_paid_clicks_are_idempotent(): void
    {
        $payment = $this->attempt();
        Http::preventStrayRequests();
        Http::fake(['api.sandbox.midtrans.com/v2/*/status' => Http::response($this->data($payment, 'settlement'))]);
        $this->submit($payment);
        $order = $payment->reservation->fresh();
        $codes = $order->tickets()->pluck('code')->all();
        $this->assertSame('confirmed', $order->status);
        $this->assertCount(3, array_unique($codes));
        $this->assertNotContains(null, $codes);
        $this->assertSame('success', $payment->fresh()->status);
        $this->submit($payment);
        Http::assertSentCount(1);
        $this->assertSame($codes, $order->tickets()->pluck('code')->all());
        $this->assertNull($order->seat_released_at);
        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_webhook_interleaved_during_expire_wins_over_a_stale_closed_response(): void
    {
        $payment = $this->attempt();
        Http::preventStrayRequests();
        $reads = 0;
        Http::fake([
            'api.sandbox.midtrans.com/v2/*/status' => function () use ($payment, &$reads) {
                $state = match (++$reads) {
                    1 => 'pending', 2 => 'settlement', default => 'expire'
                };

                return Http::response($this->data($payment, $state));
            },
            'api.sandbox.midtrans.com/v2/*/expire' => function () use ($payment) {
                $body = ['order_id' => $payment->order_id, 'gross_amount' => '300000.00', 'status_code' => '200'];
                $body['signature_key'] = hash('sha512', $payment->order_id.'200300000.00'.config('midtrans.server_key'));
                $this->postJson(route('payments.webhook'), $body)->assertOk();

                return Http::response(['status_code' => '412']);
            },
        ]);
        $this->submit($payment);
        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame('confirmed', $payment->reservation->fresh()->status);
        $this->assertNull($payment->reservation->fresh()->seat_released_at);
        $this->assertSame(3, $payment->reservation->tickets()->whereNotNull('code')->count());
        $this->assertNull($payment->fresh()->closed_at);
    }

    public function test_another_active_attempt_prevents_releasing_the_reservation(): void
    {
        $payment = $this->attempt();
        $other = PaymentAttempt::factory()->for($payment->reservation)->create(['amount' => 300000]);
        Http::preventStrayRequests();
        Http::fake(['api.sandbox.midtrans.com/v2/*/status' => Http::response($this->data($payment, 'expire'))]);
        $this->submit($payment);
        $this->assertNotNull($payment->fresh()->closed_at);
        $this->assertNull($other->fresh()->closed_at);
        $this->assertTrue($payment->reservation->fresh()->payment_hold);
        $this->assertNull($payment->reservation->fresh()->seat_released_at);
        $this->assertSame(0, $payment->reservation->schedule->availableSeats());
    }

    public function test_active_checkout_is_not_cancelled_to_make_room_for_other_buyers(): void
    {
        $payment = $this->attempt(false);
        Reservation::factory()->for($payment->reservation->schedule, 'schedule')->create(['quantity' => 1]);
        Http::preventStrayRequests();
        $this->submit($payment);
        Http::assertNothingSent();
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertTrue($payment->reservation->fresh()->payment_hold);
    }

    public function test_event_end_allows_closing_before_local_reservation_deadline(): void
    {
        $payment = $this->attempt(false);
        $payment->reservation->schedule->update(['date' => '2026-11-10', 'start_time' => '09:00', 'end_time' => '12:00']);
        Http::preventStrayRequests();
        Http::fake(['api.sandbox.midtrans.com/v2/*/status' => Http::response($this->data($payment, 'expire'))]);
        $this->submit($payment);
        $this->assertSame('expired', $payment->reservation->fresh()->status);
        $this->assertSame(3, $payment->reservation->schedule->availableSeats());
        $this->assertTrue($payment->reservation->expires_at->isFuture());
    }

    public function test_a_second_process_cannot_enter_cancellation_while_the_attempt_lock_is_held(): void
    {
        $payment = $this->attempt();
        Http::preventStrayRequests();
        $lock = Cache::lock('payment-cancellation:'.$payment->id, 120);
        $this->assertTrue($lock->get());
        try {
            $this->submit($payment)->assertSessionHas('status', fn (string $message): bool => str_contains($message, 'sedang diproses'));
        } finally {
            $lock->release();
        }
        Http::assertNothingSent();
        $this->assertNull($payment->fresh()->closed_at);
    }

    public function test_cancel_requires_admin_confirmation_and_csrf(): void
    {
        $payment = $this->attempt();
        Http::preventStrayRequests();
        $url = route('admin.payments.cancel', $payment);
        $this->post($url, ['confirm' => 1])->assertRedirectToRoute('admin.login');
        $this->actingAs(User::factory()->create())->post($url, ['confirm' => 1])->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post($url)->assertSessionHasErrors('confirm');
        $this->app->detectEnvironment(fn () => 'local');
        $this->post($url, ['confirm' => 1])->assertStatus(419);
        Http::assertNothingSent();
        $this->assertNull($payment->fresh()->closed_at);
    }

    public function test_confirmed_card_authorization_cancellation_also_closes_the_snap_session(): void
    {
        $payment = $this->attempt();
        Http::preventStrayRequests();
        $reads = 0;
        Http::fake([
            'api.sandbox.midtrans.com/v2/*/status' => function () use ($payment, &$reads) {
                return Http::response([...$this->data($payment, ++$reads === 1 ? 'authorize' : 'cancel'), 'payment_type' => 'credit_card']);
            },
            'api.sandbox.midtrans.com/v2/*/cancel' => Http::response(['status_code' => '200']),
            'app.sandbox.midtrans.com/snap/v1/transactions/*/cancel' => Http::response(['canceled_at' => '2026-11-10T05:00:00.000Z']),
        ]);
        $this->submit($payment);
        $this->assertSame('cancel', $payment->fresh()->provider_status);
        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->closed_at);
        $this->assertSame(3, $payment->reservation->schedule->availableSeats());
        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'api.sandbox.midtrans.com/v2/') && str_ends_with($request->url(), '/cancel'));
    }

    public function test_a_snap_close_response_does_not_override_a_provider_payment_still_in_progress(): void
    {
        $payment = $this->attempt();
        Http::preventStrayRequests();
        Http::fake([
            'api.sandbox.midtrans.com/v2/*/status' => Http::response($this->data($payment, 'pending')),
            'api.sandbox.midtrans.com/v2/*/expire' => Http::response(['status_code' => '412']),
            'app.sandbox.midtrans.com/snap/v1/transactions/*/cancel' => Http::response(['canceled_at' => '2026-11-10T05:00:00.000Z']),
        ]);
        $this->submit($payment);
        $this->assertSame('uncertain', $payment->fresh()->listingStatus());
        $this->assertNull($payment->fresh()->closed_at);
        $this->assertTrue($payment->reservation->fresh()->payment_hold);
        $this->assertSame('pending', $payment->fresh()->provider_status);
    }

    public function test_refund_status_is_traceable_without_downgrading_success_or_removing_tickets(): void
    {
        $payment = $this->attempt();
        Http::preventStrayRequests();
        $state = 'settlement';
        Http::fake(['api.sandbox.midtrans.com/v2/*/status' => function () use ($payment, &$state) {
            return Http::response($this->data($payment, $state));
        }]);
        $this->submit($payment);
        $codes = $payment->reservation->tickets()->pluck('code')->all();
        $state = 'refund';
        app(Payments::class)->reconcile($payment->fresh());
        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame('success', $payment->fresh()->listingStatus());
        $this->assertSame('refund', $payment->fresh()->provider_status);
        $this->assertSame($codes, $payment->reservation->tickets()->pluck('code')->all());
        $this->assertNull($payment->reservation->fresh()->seat_released_at);
        $this->assertDatabaseCount('journal_entries', 0);
        Http::assertSentCount(2);
    }

    public function test_sandbox_guards_prevent_cancelling_with_production_mode_or_a_production_record(): void
    {
        $payment = $this->attempt();
        Http::preventStrayRequests();
        config(['midtrans.is_production' => true]);
        $this->submit($payment);
        config(['midtrans.is_production' => false]);
        $payment->forceFill(['environment' => 'production'])->save();
        $this->submit($payment);
        Http::assertNothingSent();
        $this->assertNull($payment->fresh()->closed_at);
        $this->assertTrue($payment->reservation->fresh()->payment_hold);
    }

    public function test_a_malformed_snap_cancellation_receipt_does_not_release_seats(): void
    {
        $payment = $this->attempt();
        Http::preventStrayRequests();
        Http::fake([
            'api.sandbox.midtrans.com/v2/*/status' => Http::response(['status_code' => '404'], 200),
            'app.sandbox.midtrans.com/snap/v1/transactions/*/cancel' => Http::response(['canceled_at' => '2026-02-30T05:00:00.000Z']),
        ]);
        $this->submit($payment);
        $this->assertNull($payment->fresh()->closed_at);
        $this->assertTrue($payment->reservation->fresh()->payment_hold);
        $this->assertSame('not_found', $payment->fresh()->provider_status);
        $this->assertSame('uncertain', $payment->fresh()->listingStatus());
    }
}
