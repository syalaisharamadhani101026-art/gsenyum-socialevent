<?php

namespace Tests\Feature;

use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Models\User;
use App\Support\Payments;
use App\Support\ReserveSeats;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-08 10:00:00', 'Asia/Jakarta'));
        config(['midtrans.client_key' => 'SB-Mid-client-testing-key-only', 'midtrans.server_key' => 'SB-Mid-server-testing-secret-only', 'midtrans.is_production' => false]);
        Http::preventStrayRequests();
    }

    private function order(int $quantity = 3, ?EventSchedule $schedule = null): Reservation
    {
        return app(ReserveSeats::class)->confirm(($schedule ?? EventSchedule::factory()->published()->create(['capacity' => $quantity]))->id, [
            'buyer_name' => 'Budi', 'buyer_email' => 'budi@example.test', 'buyer_whatsapp' => '081234567890',
            'quantity' => $quantity, 'holders' => array_slice(['Budi', 'Anita', 'Citra'], 0, $quantity),
        ], 350000, (string) Str::uuid(), hash('sha256', 'payment-owner'));
    }

    private function fakeGateway(string $state = 'pending', array $extra = []): void
    {
        $this->resetGateway();
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'sandbox-token-testing', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/sandbox-token-testing'], 201),
            'api.sandbox.midtrans.com/v2/*/status' => function ($request) use ($state, $extra) {
                $orderId = basename(dirname($request->url()));
                $attempt = PaymentAttempt::where('order_id', $orderId)->firstOrFail();

                return Http::response($this->providerData($attempt, $state, $extra));
            },
            'api.sandbox.midtrans.com/v2/*/expire' => Http::response(['status_code' => '407']),
        ]);
    }

    private function resetGateway(): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
    }

    private function providerData(PaymentAttempt $attempt, string $state = 'settlement', array $extra = []): array
    {
        return array_replace(['order_id' => $attempt->order_id, 'gross_amount' => $attempt->amount.'.00',
            'currency' => 'IDR', 'status_code' => '200', 'transaction_status' => $state,
            'transaction_id' => 'provider-testing-'.$attempt->id, 'payment_type' => 'bank_transfer'], $extra);
    }

    private function notification(PaymentAttempt $attempt, array $extra = []): array
    {
        $data = $this->providerData($attempt, extra: $extra);
        $data['signature_key'] = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].config('midtrans.server_key'));

        return $data;
    }

    public function test_three_holders_receive_three_stable_unique_codes_only_after_server_verification(): void
    {
        $this->fakeGateway();
        $order = $this->order();
        $this->withSession(['reservation_owner' => 'payment-owner'])->post(route('payments.store', $order), ['amount' => 1])
            ->assertRedirectToRoute('payments.show', $order);
        $attempt = PaymentAttempt::firstOrFail();
        $this->assertSame($order->total, $attempt->amount);
        Http::assertSent(fn ($request) => $request->method() === 'POST' && $request['transaction_details']['gross_amount'] === 1050000
            && $request['expiry']['duration'] === 29 && $request['page_expiry']['duration'] === 29);
        $this->get(route('payments.show', $order))->assertOk()->assertSee('sandbox-token-testing')->assertSee(config('midtrans.client_key'))->assertDontSee(config('midtrans.server_key'))->assertHeader('Cache-Control', 'no-store, private');
        $this->assertNotSame('sandbox-token-testing', DB::table('payment_attempts')->value('snap_token'));
        $this->post(route('payments.check', $order), ['transaction_status' => 'settlement', 'status_code' => '200'])->assertRedirectToRoute('reservations.result');
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(0, $order->tickets()->whereNotNull('code')->count());

        $this->fakeGateway('settlement');
        $this->postJson(route('payments.webhook'), $this->notification($attempt))->assertOk();
        $codes = $order->tickets()->pluck('code')->all();
        $this->assertCount(3, array_unique($codes));
        foreach ($codes as $code) {
            $this->assertMatchesRegularExpression('/^GS-[A-F0-9]{12}$/', $code);
        }
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertDatabaseCount('journal_entries', 0);
        $this->assertDatabaseCount('event_expenses', 0);
        $this->assertSame(0, $order->schedule->fresh()->availableSeats());
        $this->postJson(route('payments.webhook'), $this->notification($attempt))->assertOk();
        $this->fakeGateway('pending');
        $this->postJson(route('payments.webhook'), $this->notification($attempt, ['transaction_status' => 'deny']))->assertOk();
        $this->assertSame($codes, $order->tickets()->pluck('code')->all());
        $this->assertSame('success', $attempt->fresh()->status);
        $this->post('/cek-reservasi', ['code' => $order->code, 'email' => $order->buyer_email])->assertOk()->assertSee('Terkonfirmasi')->assertSee($codes[2])->assertSee('Citra');
        $this->actingAs(User::factory()->admin()->create())->get('/admin/reservasi/'.$order->id)->assertOk()->assertSee($codes[0])->assertSee($codes[2]);
        $this->get('/admin/pembayaran-midtrans')->assertOk()->assertSee($attempt->order_id)->assertSee('Berhasil');
    }

    public function test_active_attempt_and_token_are_reused_for_double_clicks(): void
    {
        $this->fakeGateway();
        $order = $this->order();
        $first = app(Payments::class)->checkout($order);
        $second = app(Payments::class)->checkout($order);
        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('payment_attempts', 1);
        $this->assertCount(1, Http::recorded(fn ($request) => str_contains($request->url(), '/snap/v1/transactions')));
    }

    public function test_signature_is_required_and_wrong_signed_amount_is_rejected_before_provider_request(): void
    {
        Http::fake();
        $order = $this->order();
        $attempt = PaymentAttempt::factory()->for($order)->create(['amount' => $order->total]);
        $this->postJson(route('payments.webhook'), ['order_id' => $attempt->order_id, 'signature_key' => 'wrong'])->assertForbidden();
        $this->postJson(route('payments.webhook'), $this->notification($attempt, ['gross_amount' => '1.00']))->assertUnprocessable();
        Http::assertNothingSent();
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(0, $order->tickets()->whereNotNull('code')->count());
    }

    public static function mismatches(): array
    {
        return ['amount' => [['gross_amount' => '1.00']], 'fraction' => [['gross_amount' => '1050000.50']], 'order' => [['order_id' => 'another-order']], 'currency' => [['currency' => 'USD']]];
    }

    #[DataProvider('mismatches')]
    public function test_provider_data_must_match_saved_order_amount_and_currency(array $extra): void
    {
        $this->fakeGateway(extra: $extra);
        $order = $this->order();
        $attempt = app(Payments::class)->checkout($order);
        $this->postJson(route('payments.webhook'), $this->notification($attempt))->assertUnprocessable();
        $this->assertTrue($order->fresh()->payment_hold);
        $this->assertSame('unknown', $attempt->fresh()->status);
        $this->assertSame(0, $order->tickets()->whereNotNull('code')->count());
    }

    public static function providerStates(): array
    {
        return [
            'pending' => ['pending', [], 'pending', false],
            'declined method' => ['deny', ['fraud_status' => 'deny'], 'failed', false],
            'cancelled method' => ['cancel', [], 'failed', false],
            'failure' => ['failure', [], 'failed', false],
            'settlement' => ['settlement', [], 'success', true],
            'card accepted' => ['capture', ['payment_type' => 'credit_card', 'fraud_status' => 'accept'], 'success', true],
            'card challenge' => ['capture', ['payment_type' => 'credit_card', 'fraud_status' => 'challenge'], 'unknown', false],
            'card no fraud' => ['capture', ['payment_type' => 'credit_card'], 'unknown', false],
            'settlement fraud rejected' => ['settlement', ['fraud_status' => 'deny'], 'unknown', false],
        ];
    }

    #[DataProvider('providerStates')]
    public function test_provider_status_and_fraud_rules(string $state, array $extra, string $expected, bool $paid): void
    {
        $this->fakeGateway($state, $extra);
        $order = $this->order();
        $attempt = app(Payments::class)->checkout($order);
        $result = app(Payments::class)->reconcile($attempt);
        $this->assertSame($expected, $result->status);
        $this->assertSame($paid ? 3 : 0, $order->tickets()->whereNotNull('code')->count());
        $this->assertSame(0, $order->schedule->availableSeats());
        $this->assertSame($paid ? 'confirmed' : 'pending', $order->fresh()->status);
        if (! $paid) {
            $this->assertNull($result->closed_at);
            $this->assertTrue($order->fresh()->payment_hold);
        }
    }

    public function test_create_timeout_keeps_identity_and_reconciles_before_recovering_same_order(): void
    {
        $posts = 0;
        $ids = [];
        Http::fake(function ($request) use (&$posts, &$ids) {
            if ($request->method() === 'GET') {
                return Http::response(['status_code' => '404'], 404);
            }
            $ids[] = $request['transaction_details']['order_id'];
            if (++$posts === 1) {
                throw new ConnectionException('Authorization: '.config('midtrans.server_key'));
            }

            return Http::response(['token' => 'sandbox-token-recovered', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/recovered'], 201);
        });
        $order = $this->order();
        $this->withSession(['reservation_owner' => 'payment-owner'])->post(route('payments.store', $order))->assertRedirectToRoute('reservations.result');
        $this->get(route('reservations.result'))->assertOk()->assertDontSee(config('midtrans.server_key'))->assertSee('belum dapat dihubungi');
        $this->assertDatabaseCount('payment_attempts', 1);
        $this->assertTrue($order->fresh()->payment_hold);
        $this->post(route('payments.store', $order))->assertRedirectToRoute('reservations.result');
        $this->assertSame(1, $posts);
        $this->travel(31)->seconds();
        $this->post(route('payments.store', $order))->assertRedirectToRoute('payments.show', $order);
        $this->assertSame(2, $posts);
        $this->assertSame($ids[0], $ids[1]);
        $this->assertDatabaseCount('payment_attempts', 1);
        $this->assertSame('sandbox-token-recovered', PaymentAttempt::firstOrFail()->snap_token);
    }

    public function test_http_200_with_provider_404_recovers_connection_failure_using_the_same_order(): void
    {
        $posts = 0;
        $orderIds = [];
        Http::fake(function ($request) use (&$posts, &$orderIds) {
            if ($request->method() === 'GET') {
                return Http::response(['status_code' => '404'], 200);
            }
            $orderIds[] = $request['transaction_details']['order_id'];
            if (++$posts === 1) {
                throw new ConnectionException('cURL error 7: connection denied');
            }

            return Http::response(['token' => 'sandbox-token-restored',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/restored'], 201);
        });
        $order = $this->order(1);

        $this->withSession(['reservation_owner' => 'payment-owner'])->post(route('payments.store', $order))
            ->assertRedirectToRoute('reservations.result');
        $attempt = PaymentAttempt::sole();
        $this->post(route('payments.check', $order))->assertRedirectToRoute('reservations.result');
        $this->assertSame('not_found', $attempt->fresh()->provider_status);
        $this->assertSame('unknown', $attempt->fresh()->status);
        $this->assertTrue($order->fresh()->payment_hold);
        $this->travel(31)->seconds();

        $this->post(route('payments.store', $order))->assertRedirectToRoute('payments.show', $order);

        $this->assertSame([$attempt->order_id, $attempt->order_id], $orderIds);
        $this->assertDatabaseCount('payment_attempts', 1);
        $this->assertSame('sandbox-token-restored', $attempt->fresh()->snap_token);
        $this->assertNull($order->fresh()->paid_at);
        $this->assertSame(0, $order->tickets()->whereNotNull('code')->count());
    }

    public function test_clock_deadline_and_404_or_provider_failure_do_not_release_payment_seats(): void
    {
        $this->fakeGateway();
        $order = $this->order();
        $attempt = app(Payments::class)->checkout($order);
        $this->travel(31)->minutes();
        $this->resetGateway();
        Http::fake(['*/status' => Http::response(['status_code' => '404'], 404), '*/expire' => Http::response(['status_code' => '404'], 404)]);
        $result = app(Payments::class)->reconcile($attempt);
        $this->assertSame('unknown', $result->status);
        $this->assertSame('pending', $order->fresh()->effectiveStatus());
        $this->assertSame(0, $order->schedule->fresh()->availableSeats());
        $this->artisan('app:reconcile-payments')->assertExitCode(1);
        $this->resetGateway();
        Http::fake(['*/status' => Http::response([], 503)]);
        $this->withSession(['reservation_owner' => 'payment-owner'])->post(route('payments.check', $order))->assertRedirectToRoute('reservations.result');
        $this->assertSame(0, $order->schedule->fresh()->availableSeats());
    }

    public function test_verified_expiry_releases_seats_and_late_success_is_reviewed_without_issuing_tickets(): void
    {
        $this->fakeGateway();
        $order = $this->order();
        $attempt = app(Payments::class)->checkout($order);
        $this->travel(31)->minutes();
        $this->fakeGateway('expire');
        app(Payments::class)->reconcile($attempt);
        $this->assertSame(3, $order->schedule->fresh()->availableSeats());
        $this->assertSame('expired', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->seat_released_at);
        $newOrder = $this->order(3, $order->schedule);
        $this->fakeGateway('settlement');
        $this->postJson(route('payments.webhook'), $this->notification($attempt))->assertOk();
        $this->assertSame('review', $order->fresh()->status);
        $this->assertSame('review', $attempt->fresh()->status);
        $this->assertNotNull($attempt->fresh()->paid_at);
        $this->assertSame(0, $order->tickets()->whereNotNull('code')->count());
        $this->assertSame('pending', $newOrder->fresh()->status);
        $this->assertSame(0, $newOrder->schedule->fresh()->availableSeats());
    }

    public function test_payment_after_local_deadline_still_confirms_when_hold_was_never_released(): void
    {
        $this->fakeGateway();
        $order = $this->order();
        $attempt = app(Payments::class)->checkout($order);
        $this->travel(31)->minutes();
        $this->fakeGateway('settlement');
        app(Payments::class)->reconcile($attempt);
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame(3, $order->tickets()->whereNotNull('code')->count());
    }

    public function test_no_new_checkout_near_deadline_but_existing_token_can_be_resumed(): void
    {
        $this->fakeGateway();
        $order = $this->order();
        $initialTime = now()->toImmutable();
        $this->travel(25)->minutes();
        $this->withSession(['reservation_owner' => 'payment-owner'])->post(route('payments.store', $order))->assertRedirectToRoute('reservations.result');
        Http::assertNothingSent();
        $this->assertDatabaseCount('payment_attempts', 0);
        $this->assertFalse($order->fresh()->payment_hold);
        $this->travelTo($initialTime);
        $attempt = app(Payments::class)->checkout($order);
        $this->travel(25)->minutes();
        $this->assertSame($attempt->id, app(Payments::class)->checkout($order)->id);
    }

    public function test_new_attempt_requires_verified_expiry_and_enough_remaining_hold_time(): void
    {
        $this->fakeGateway();
        $order = $this->order();
        $first = app(Payments::class)->checkout($order);
        $this->fakeGateway('expire');
        app(Payments::class)->reconcile($first);
        $second = app(Payments::class)->checkout($order->fresh());
        $this->assertNotSame($first->order_id, $second->order_id);
        $this->assertDatabaseCount('payment_attempts', 2);
        $this->assertTrue($order->fresh()->payment_hold);
    }

    public static function unsafeConfig(): array
    {
        return ['empty' => ['midtrans.server_key', ''], 'placeholder' => ['midtrans.server_key', 'SB-Mid-server-YOUR_SERVER_KEY'], 'production' => ['midtrans.is_production', true], 'invalid flag' => ['midtrans.is_production', 'false'], 'production key' => ['midtrans.client_key', 'Mid-client-production']];
    }

    #[DataProvider('unsafeConfig')]
    public function test_unsafe_config_stops_checkout_without_leaking_secrets(string $key, mixed $value): void
    {
        Http::fake();
        config([$key => $value]);
        $order = $this->order();
        $this->withSession(['reservation_owner' => 'payment-owner'])->post(route('payments.store', $order))->assertRedirectToRoute('reservations.result');
        $this->get(route('reservations.result'))->assertSee('Konfigurasi Midtrans Sandbox belum siap')->assertDontSee('testing-secret-only');
        $this->assertDatabaseCount('payment_attempts', 0);
        Http::assertNothingSent();
    }

    public function test_only_owner_or_verified_lookup_session_can_pay_or_check_and_admin_is_protected(): void
    {
        $this->fakeGateway();
        $order = $this->order();
        $this->get(route('payments.show', $order))->assertNotFound();
        $this->post(route('payments.store', $order))->assertNotFound();
        $this->post(route('payments.check', $order))->assertNotFound();
        $this->post('/cek-reservasi', ['code' => $order->code, 'email' => 'wrong@example.test'])->assertUnprocessable();
        $this->post(route('payments.store', $order))->assertNotFound();
        $this->get('/admin/pembayaran-midtrans')->assertRedirectToRoute('admin.login');
        $this->post('/cek-reservasi', ['code' => $order->code, 'email' => $order->buyer_email])->assertOk()->assertSee('Bayar via Midtrans Sandbox');
        $this->post(route('payments.store', $order))->assertRedirectToRoute('payments.show', $order);
        $this->travel(61)->minutes();
        $this->get(route('payments.show', $order))->assertNotFound();
        $this->actingAs(User::factory()->create())->get('/admin/pembayaran-midtrans')->assertForbidden();
        $this->post(route('admin.payments.check', PaymentAttempt::firstOrFail()))->assertForbidden();
    }

    public function test_checkout_and_check_require_csrf_but_signed_webhook_is_exempt(): void
    {
        $this->fakeGateway();
        $order = $this->order();
        $attempt = app(Payments::class)->checkout($order);
        $this->app->detectEnvironment(fn () => 'local');
        $this->withSession(['reservation_owner' => 'payment-owner'])->post(route('payments.store', $order))->assertStatus(419);
        $this->post(route('payments.check', $order))->assertStatus(419);
        $this->postJson(route('payments.webhook'), $this->notification($attempt))->assertOk();
    }

    public function test_pending_session_is_expired_remotely_and_read_again_before_releasing_hold(): void
    {
        $this->fakeGateway();
        $order = $this->order();
        $attempt = app(Payments::class)->checkout($order);
        $this->travel(31)->minutes();
        $this->resetGateway();
        Http::fake(['*/status' => Http::sequence()->push($this->providerData($attempt, 'pending'))->push($this->providerData($attempt, 'expire')), '*/expire' => Http::response(['transaction_status' => 'expire'])]);
        app(Payments::class)->reconcile($attempt);
        Http::assertSent(fn ($request) => $request->method() === 'POST' && str_ends_with($request->url(), '/expire'));
        $this->assertSame('expired', $order->fresh()->status);
        $this->assertSame(3, $order->schedule->fresh()->availableSeats());
    }

    public function test_ticket_issuance_failure_rolls_back_paid_status_atomically(): void
    {
        $this->fakeGateway();
        $order = $this->order();
        $attempt = app(Payments::class)->checkout($order);
        $this->fakeGateway('settlement');
        ReservationTicket::saving(function (): void {
            throw new \RuntimeException('Ticket storage failed');
        });
        try {
            app(Payments::class)->reconcile($attempt);
            $this->fail('Expected ticket storage failure');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Ticket storage failed', $exception->getMessage());
        } finally {
            ReservationTicket::flushEventListeners();
        }
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertNull($attempt->fresh()->paid_at);
        $this->assertSame(0, $order->tickets()->whereNotNull('code')->count());
        $this->assertTrue($order->fresh()->payment_hold);
    }

    public function test_paid_seats_stay_occupied_and_schedule_capacity_cannot_be_lowered_below_them(): void
    {
        $this->fakeGateway('settlement');
        $order = $this->order();
        app(Payments::class)->reconcile(app(Payments::class)->checkout($order));
        $this->travel(2)->days();
        $this->assertSame(0, $order->schedule->fresh()->availableSeats());
        $this->actingAs(User::factory()->admin()->create());
        $schedule = $order->schedule;
        $this->put(route('admin.schedules.update', $schedule), [
            'date' => $schedule->date->format('Y-m-d'), 'start_time' => '18:00', 'end_time' => '21:00',
            'location' => $schedule->location, 'price' => $schedule->price, 'capacity' => 2,
            'costs' => [],
        ])->assertSessionHasErrors('capacity');
        $this->get(route('admin.schedules.show', [$schedule, 'status' => 'confirmed']))->assertOk()->assertSee($order->code);
        $this->get(route('admin.schedules.show', [$schedule, 'status' => 'pending']))->assertOk()->assertDontSee($order->code);
    }

    public function test_verified_expiry_never_downgrades_success_or_releases_confirmed_seats(): void
    {
        $this->fakeGateway('settlement');
        $order = $this->order();
        $attempt = app(Payments::class)->checkout($order);
        app(Payments::class)->reconcile($attempt);
        $codes = $order->tickets()->pluck('code')->all();
        $this->fakeGateway('expire');
        $this->travel(31)->minutes();
        app(Payments::class)->reconcile($attempt->fresh());
        $this->assertSame('success', $attempt->fresh()->status);
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame($codes, $order->tickets()->pluck('code')->all());
        $this->assertSame(0, $order->schedule->availableSeats());
    }

    public function test_admin_reverification_uses_the_same_provider_checks_and_readonly_list(): void
    {
        $this->fakeGateway();
        $order = $this->order();
        $attempt = app(Payments::class)->checkout($order);
        $this->fakeGateway('settlement');
        $this->actingAs(User::factory()->admin()->create())->from('/admin/pembayaran-midtrans')
            ->post(route('admin.payments.check', $attempt), ['status' => 'failed'])->assertRedirect('/admin/pembayaran-midtrans');
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame(3, $order->tickets()->whereNotNull('code')->count());
        $this->get('/admin/pembayaran-midtrans?status=success')->assertOk()->assertSee($attempt->order_id)->assertSee('Verifikasi ulang melalui backend.')->assertDontSee(config('midtrans.server_key'));
        $this->get('/admin/pembayaran-midtrans?status=review')->assertOk()->assertDontSee($attempt->order_id);
        $this->artisan('app:reconcile-payments', ['--order' => $attempt->order_id])->assertExitCode(0);
    }

    public function test_free_reservation_does_not_create_an_invalid_midtrans_attempt(): void
    {
        Http::fake();
        $order = $this->order();
        $order->forceFill(['unit_price' => 0, 'total' => 0])->save();
        $this->withSession(['reservation_owner' => 'payment-owner'])->post(route('payments.store', $order))->assertRedirectToRoute('reservations.result');
        $this->assertDatabaseCount('payment_attempts', 0);
        $this->assertFalse($order->fresh()->payment_hold);
        Http::assertNothingSent();
    }
}
