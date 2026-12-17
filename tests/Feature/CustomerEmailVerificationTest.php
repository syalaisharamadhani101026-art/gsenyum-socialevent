<?php

namespace Tests\Feature;

use App\Models\BanquetInquiry;
use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Models\User;
use App\Notifications\VerifyCustomerEmail;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CustomerEmailVerificationTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
        Queue::fake();
        config([
            'app.url' => 'http://127.0.0.1:8001',
            'reservation_mail.enabled' => true,
            'reservation_mail.sandbox_recipients' => ['buyer@example.test'],
            'mail.default' => 'array',
        ]);
    }

    private function oldOrder(): Reservation
    {
        $reservation = Reservation::factory()->create([
            'buyer_email' => ' BUYER@EXAMPLE.TEST ', 'status' => 'confirmed',
            'paid_at' => now(), 'quantity' => 3, 'total' => 1050000,
        ]);
        ReservationTicket::factory()->for($reservation)->count(3)->sequence(
            ['position' => 1, 'holder_name' => 'Ayu Peserta', 'code' => 'GS-A1B2C3D4E5F6'],
            ['position' => 2, 'holder_name' => 'Bima Peserta', 'code' => 'GS-123456ABCDEF'],
            ['position' => 3, 'holder_name' => 'Citra Peserta', 'code' => 'GS-987654FEDCBA'],
        )->create();
        PaymentAttempt::factory()->for($reservation)->create([
            'amount' => 1050000, 'status' => 'success', 'paid_at' => now(),
            'verified_at' => now(), 'provider_status' => 'settlement',
        ]);

        return $reservation;
    }

    private function oldInquiry(): BanquetInquiry
    {
        return BanquetInquiry::create([
            'code' => 'INQ-OLD-001', 'package_type' => 'wedding',
            'package_name' => 'Wedding Test', 'venue_name' => 'Ballroom',
            'event_date' => now()->addMonth()->toDateString(), 'pax' => 50,
            'estimated_cost' => 22500000, 'contact_name' => 'Pembeli',
            'contact_email' => ' Buyer@Example.Test ', 'contact_whatsapp' => '081234567890',
            'status' => 'new',
        ]);
    }

    private function verificationUrl(User $user): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id, 'hash' => sha1($user->getEmailForVerification()),
        ]);
    }

    public function test_registration_queues_verification_and_hides_old_history_until_verified(): void
    {
        $order = $this->oldOrder();
        $inquiry = $this->oldInquiry();
        $this->post(route('register.store'), [
            'name' => 'Pembeli', 'email' => 'buyer@example.test',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirectToRoute('verification.notice');

        $user = User::where('email', 'buyer@example.test')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        Queue::assertPushed(SendQueuedNotifications::class, fn (SendQueuedNotifications $job): bool => $job->notification instanceof VerifyCustomerEmail
            && $job->connection === 'reservation_mail'
            && $job->queue === 'reservation-mail'
            && $job->afterCommit === true
            && $job->shouldBeEncrypted === true);
        $this->assertStringStartsWith('http://127.0.0.1:8001/verifikasi-email/', (new VerifyCustomerEmail)->toMail($user)->actionUrl);
        $this->get(route('verification.notice'))->assertOk()->assertSee('Verifikasi Email Anda')
            ->assertDontSee($order->code)->assertDontSee($inquiry->code);
        $this->get(route('customer.dashboard'))->assertRedirectToRoute('verification.notice');
        $this->get(route('customer.reservations.show', $order))->assertRedirectToRoute('verification.notice');
        $this->get(route('reservations.result'))->assertRedirectToRoute('reservations.lookup');
        $this->get(route('reservations.tickets.download', $order))->assertNotFound();
        $this->get(route('payments.show', $order))->assertNotFound();

        $this->get($this->verificationUrl($user))->assertRedirectToRoute('customer.dashboard');
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->get(route('customer.dashboard'))->assertOk()->assertSee($order->code)
            ->assertSee($inquiry->code)->assertSee('3 Kursi');
        $this->get(route('customer.reservations.show', $order))->assertRedirectToRoute('reservations.result');
        $this->get(route('reservations.result'))->assertOk()->assertSee('Ayu Peserta')->assertSee('Citra Peserta');
        $this->get(route('reservations.tickets.download', $order))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_another_account_cannot_open_order_by_guessing_id(): void
    {
        $order = $this->oldOrder();
        $inquiry = $this->oldInquiry();
        $this->actingAs(User::factory()->create(['email' => 'other@example.test']));
        $this->get(route('customer.dashboard'))->assertOk()->assertDontSee($order->code)->assertDontSee($inquiry->code);
        $this->get(route('customer.reservations.show', $order))->assertNotFound();
        $this->get(route('reservations.tickets.download', $order))->assertNotFound();
        $this->get(route('payments.show', $order))->assertNotFound();
        $this->post(route('payments.store', $order))->assertNotFound();
    }

    public function test_switching_accounts_clears_old_session_grants(): void
    {
        $order = $this->oldOrder();
        $this->actingAs(User::factory()->create(['email' => 'buyer@example.test']));
        User::factory()->create(['email' => 'other@example.test']);
        $this->get(route('customer.reservations.show', $order))->assertRedirectToRoute('reservations.result');
        $this->get(route('reservations.result'))->assertOk();
        $this->withSession(['verified_reservations' => [$order->id => now()->addHour()->timestamp]]);
        $this->post(route('logout'))->assertRedirectToRoute('home');
        $this->post(route('login.attempt'), ['email' => 'other@example.test', 'password' => 'password'])
            ->assertRedirectToRoute('customer.dashboard');
        $this->get(route('reservations.result'))->assertRedirectToRoute('reservations.lookup');
        $this->get(route('reservations.tickets.download', $order))->assertNotFound();
        $this->assertNull(session('verified_reservations.'.$order->id));
    }

    public function test_signed_link_rejects_tampering_expiry_and_wrong_account_but_is_safe_to_repeat(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'buyer@example.test']);
        $url = $this->verificationUrl($user);
        $this->actingAs($user)->get($url.'&changed=1')->assertStatus(410);
        $this->assertNull($user->fresh()->email_verified_at);
        $other = User::factory()->unverified()->create(['email' => 'other@example.test']);
        $this->actingAs($other)->get($url)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
        $this->actingAs($user)->get($url)->assertRedirectToRoute('customer.dashboard');
        $verifiedAt = $user->fresh()->email_verified_at;
        $this->get($url)->assertRedirectToRoute('customer.dashboard');
        $this->assertTrue($verifiedAt->equalTo($user->fresh()->email_verified_at));
        $expired = User::factory()->unverified()->create(['email' => 'expired@example.test']);
        $expiredUrl = $this->verificationUrl($expired);
        $this->travel(61)->minutes();
        $this->actingAs($expired)->get($expiredUrl)->assertStatus(410);
        $this->assertNull($expired->fresh()->email_verified_at);
    }

    public function test_signed_link_requires_matching_login(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'buyer@example.test']);
        $url = $this->verificationUrl($user);
        $this->get($url)->assertRedirectToRoute('login');
        $this->post(route('login.attempt'), ['email' => 'buyer@example.test', 'password' => 'password'])
            ->assertRedirect($url);
        $this->get($url)->assertRedirectToRoute('customer.dashboard');
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_resend_is_throttled_and_blocked_email_can_be_retried(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'buyer@example.test']);
        $this->actingAs($user);
        foreach (range(1, 3) as $attempt) {
            $this->post(route('verification.send'))->assertRedirectToRoute('verification.notice');
        }
        Queue::assertPushed(SendQueuedNotifications::class, 3);
        $this->post(route('verification.send'))->assertTooManyRequests();
        $this->travel(61)->seconds();
        config(['reservation_mail.sandbox_recipients' => []]);
        $this->post(route('verification.send'))->assertRedirectToRoute('verification.notice')
            ->assertSessionHas('verification_error');
        Queue::assertPushed(SendQueuedNotifications::class, 3);
    }

    public function test_legacy_unverified_user_and_admin_keep_separate_access_rules(): void
    {
        $legacy = User::factory()->unverified()->create(['email' => 'buyer@example.test']);
        $this->actingAs($legacy)->get(route('customer.dashboard'))->assertRedirectToRoute('verification.notice');
        $this->get(route('verification.notice'))->assertOk()->assertSee('Kirim Ulang Email Verifikasi');
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk();
        $this->get(route('verification.notice'))->assertRedirectToRoute('admin.dashboard');
        $this->get(route('customer.dashboard'))->assertForbidden();
    }

    public function test_guest_can_reserve_three_tickets_and_lookup_without_account(): void
    {
        $schedule = EventSchedule::factory()->published()->create(['date' => now()->addDay()->toDateString()]);
        $form = $this->get(route('reservations.create', $schedule->slug))->assertOk()->viewData('token');
        $this->post(route('reservations.preview', $schedule->slug), [
            'form_token' => $form, 'buyer_name' => 'Pembeli', 'buyer_email' => 'buyer@example.test',
            'buyer_whatsapp' => '081234567890', 'quantity' => 3, 'holders' => ['Ayu', 'Bima', 'Citra'],
        ])->assertRedirectToRoute('reservations.summary', $form);
        $this->post(route('reservations.store', $form), [
            'confirm' => 1, 'quote_token' => session('reservation_forms.'.$form.'.quote_token'),
        ])->assertRedirectToRoute('reservations.result');
        $order = Reservation::sole();
        $this->assertSame(3, $order->tickets()->count());
        $this->post(route('reservations.lookup.store'), ['code' => $order->code, 'email' => 'buyer@example.test'])
            ->assertOk()->assertSee($order->code)->assertSee('Citra');
        $this->get(route('reservations.result'))->assertOk();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_normalizes_email_before_duplicate_check(): void
    {
        User::factory()->create(['email' => 'buyer@example.test']);

        $this->post(route('register.store'), [
            'name' => 'Orang Lain', 'email' => ' BUYER@EXAMPLE.TEST ',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
        Queue::assertNothingPushed();
    }
}
