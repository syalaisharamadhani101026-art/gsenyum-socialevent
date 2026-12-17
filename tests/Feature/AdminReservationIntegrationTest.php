<?php

namespace Tests\Feature;

use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminReservationIntegrationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function document(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);

        return new DOMXPath($document);
    }

    public function test_legacy_list_redirects_and_reservation_menu_is_removed_from_operational_navigation(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.reservations.index'))
            ->assertRedirectToRoute('admin.schedules.index');
        $response = $this->get(route('admin.schedules.index'))->assertOk()->assertDontSee('Reservasi &amp; Tiket', false);
        $document = $this->document($response->getContent());
        $this->assertCount(0, $document->query('//nav[@class="admin-navigation"]//a[@href="'.route('admin.reservations.index').'"]'));
        $this->assertCount(1, $document->query('//nav[@class="admin-navigation"]//a[@href="'.route('admin.schedules.index').'"][@aria-current="page"]'));
    }

    public function test_legacy_schedule_links_preserve_valid_filters_and_invalid_schedules_return_to_sales_list(): void
    {
        $schedule = EventSchedule::factory()->create();
        $this->actingAs(User::factory()->admin()->create());
        $filters = ['q' => 'Ayu', 'status' => 'pending', 'page' => 2];
        $this->get(route('admin.reservations.index', ['schedule_id' => $schedule->id, ...$filters]))
            ->assertRedirect(route('admin.schedules.show', ['schedule' => $schedule->id, ...$filters]).'#reservasi-acara');
        foreach ([999999, 'invalid', ['bad']] as $id) {
            $this->get(route('admin.reservations.index', ['schedule_id' => $id]))->assertRedirectToRoute('admin.schedules.index');
        }
    }

    public static function reservationStatuses(): array
    {
        return [['pending', ['active', 'uncertain']], ['expired', ['expired']], ['confirmed', ['confirmed']], ['review', ['review']]];
    }

    #[DataProvider('reservationStatuses')]
    public function test_status_filter_keeps_effective_expiry_rules_and_limits_search_to_current_schedule(string $status, array $expected): void
    {
        $this->freezeTime();
        $schedule = EventSchedule::factory()->create();
        $states = ['active' => [], 'expired' => ['expires_at' => now()->subMinute()],
            'uncertain' => ['payment_hold' => true, 'expires_at' => now()->subMinute()],
            'confirmed' => ['status' => 'confirmed', 'paid_at' => now()], 'review' => ['status' => 'review']];
        $orders = [];
        foreach ($states as $key => $state) {
            $orders[$key] = Reservation::factory()->for($schedule, 'schedule')->create(['buyer_name' => 'Ayu '.$key, ...$state]);
        }
        $other = Reservation::factory()->create(['buyer_name' => 'Ayu luar', 'status' => $status]);
        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.schedules.show', [$schedule, 'q' => 'Ayu', 'status' => $status]))
            ->assertOk()->assertDontSee($other->code)->assertViewHas('reservations', fn ($items): bool => $items->total() === count($expected));
        foreach ($orders as $key => $order) {
            if (in_array($key, $expected, true)) {
                $response->assertSee($order->code);
            } else {
                $response->assertDontSee($order->code);
            }
        }
    }

    public function test_eye_detail_and_back_links_keep_schedule_search_status_and_page_without_granting_external_redirects(): void
    {
        $schedule = EventSchedule::factory()->create();
        Reservation::factory()->for($schedule, 'schedule')->count(17)->create(['buyer_name' => 'Ayu', 'status' => 'confirmed']);
        $filters = ['q' => 'Ayu', 'status' => 'confirmed', 'page' => 2];
        $this->actingAs(User::factory()->admin()->create());
        $response = $this->get(route('admin.schedules.show', [$schedule, ...$filters]))->assertOk()
            ->assertViewHas('reservations', fn ($items): bool => $items->count() === 2);
        $document = $this->document($response->getContent());
        $detailUrl = $document->evaluate('string(//table[contains(@class,"schedule-reservations-table")]/tbody/tr[1]/td[last()]//a/@href)');
        $reservation = $response->viewData('reservations')->first();
        $this->assertSame(route('admin.reservations.show', [$reservation, ...$filters]), $detailUrl);
        $detail = $this->get($detailUrl)->assertOk();
        $document = $this->document($detail->getContent());
        $back = route('admin.schedules.show', [$schedule, ...$filters]).'#reservasi-acara';
        $this->assertSame($back, $document->evaluate('string(//main/div[contains(@class,"management-heading")]/a/@href)'));
        $this->assertCount(1, $document->query('//header//a[@href="'.$back.'"]'));
        $this->get($back)->assertOk()->assertViewHas('reservations', fn ($items): bool => $items->count() === 2);
        $this->get(route('admin.reservations.show', [$reservation, 'return_url' => 'https://outside.example', 'schedule_id' => 999999]))
            ->assertOk()->assertViewHas('returnUrl', route('admin.schedules.show', $schedule).'#reservasi-acara')->assertDontSee('outside.example');
    }

    public function test_old_detail_url_remains_read_only_with_three_tickets_payment_status_and_no_accounting_blocks(): void
    {
        $reservation = Reservation::factory()->create(['status' => 'confirmed', 'paid_at' => now(), 'quantity' => 3]);
        ReservationTicket::factory()->for($reservation)->count(3)->sequence(
            ['position' => 1, 'holder_name' => 'Ayu', 'code' => 'GS-A1B2C3D4E5F6'],
            ['position' => 2, 'holder_name' => 'Bima', 'code' => 'GS-123456ABCDEF'],
            ['position' => 3, 'holder_name' => 'Citra', 'code' => 'GS-987654FEDCBA'],
        )->create();
        PaymentAttempt::factory()->for($reservation)->create(['status' => 'failed']);
        PaymentAttempt::factory()->for($reservation)->create(['status' => 'success', 'paid_at' => now(), 'verified_at' => now(), 'advance_status' => 'failed']);
        $response = $this->actingAs(User::factory()->admin()->create())->get('/admin/reservasi/'.$reservation->id)
            ->assertOk()->assertSee($reservation->buyer_name)->assertSee($reservation->buyer_email)->assertSee('Berhasil')->assertSee('Sandbox / Demo')
            ->assertDontSee('Jurnal Pembayaran &amp; Pendapatan', false)->assertDontSee('Pemetaan Jurnal')->assertDontSee('Proses Ulang Jurnal')->assertDontSee('Gagal posting');
        $document = $this->document($response->getContent());
        $this->assertCount(1, $document->query('//h1'));
        $this->assertCount(4, $document->query('//button[@data-copy-code]'));
        $this->assertCount(1, $document->query('//nav[@class="admin-navigation"]/a[@aria-current="page"][@href="'.route('admin.schedules.index').'"]'));
        foreach ($reservation->tickets as $ticket) {
            $response->assertSee($ticket->holder_name)->assertSee($ticket->code);
        }
        $this->post('/admin/reservasi/'.$reservation->id, ['status' => 'pending'])->assertMethodNotAllowed();
        $this->assertSame('confirmed', $reservation->fresh()->status);
        $this->get(route('admin.schedules.show', $reservation->schedule))->assertOk()->assertDontSee('Pemetaan Jurnal')
            ->assertDontSee('Jurnal Pembayaran &amp; Pendapatan', false)->assertDontSee('Proses Ulang Jurnal');
    }

    public function test_unpaid_detail_remains_visible_without_payment_actions_or_accounting_access(): void
    {
        $reservation = Reservation::factory()->create();
        ReservationTicket::factory()->for($reservation)->create(['holder_name' => 'Peserta Belum Lunas']);
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.reservations.show', $reservation))->assertOk()
            ->assertSee('Menunggu Pembayaran')->assertSee('Peserta Belum Lunas')->assertSee('Kode tiket belum diterbitkan')
            ->assertDontSee('Pemetaan Jurnal')->assertDontSee('Proses Ulang Jurnal')->assertDontSee('data-confirm-title');
    }

    public function test_accounting_area_preserves_paginated_error_review_and_retry_access_without_posting_on_get(): void
    {
        Http::preventStrayRequests();
        Mail::fake();
        $reservation = Reservation::factory()->create(['status' => 'confirmed', 'paid_at' => now()]);
        PaymentAttempt::factory()->for($reservation)->count(16)->create(['environment' => 'production', 'status' => 'success', 'paid_at' => now(),
            'advance_status' => 'failed', 'advance_problem' => 'posting_failed']);
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.accounts.index'))->assertOk()->assertSee(route('admin.revenue-mapping.edit'), false);
        $response = $this->get(route('admin.revenue-mapping.edit'))->assertOk()->assertSee('Pemrosesan Jurnal Pembayaran')
            ->assertSee('Gagal posting')->assertSee('Proses Ulang Jurnal')->assertViewHas('payments', fn ($items): bool => $items->count() === 15 && $items->total() === 16);
        $document = $this->document($response->getContent());
        $this->assertCount(15, $document->query('//form[@data-confirm-title="Proses ulang jurnal?"]'));
        $this->get(route('admin.revenue-mapping.edit', ['page' => 2]))->assertOk()->assertViewHas('payments', fn ($items): bool => $items->count() === 1);
        $this->assertDatabaseCount('journal_entries', 0);
        $this->assertSame(16, PaymentAttempt::where('advance_status', 'failed')->count());
        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_legacy_and_new_admin_entrypoints_stay_protected_and_filter_values_are_validated(): void
    {
        $reservation = Reservation::factory()->create();
        $paths = [route('admin.reservations.index'), route('admin.reservations.show', $reservation),
            route('admin.schedules.show', $reservation->schedule), route('admin.revenue-mapping.edit')];
        foreach ($paths as $path) {
            $this->get($path)->assertRedirectToRoute('admin.login');
        }
        $this->actingAs(User::factory()->create());
        foreach ($paths as $path) {
            $this->get($path)->assertForbidden();
        }
        $this->actingAs(User::factory()->admin()->create());
        foreach ([['status' => 'success'], ['q' => ['invalid']], ['page' => 0]] as $filter) {
            $field = array_key_first($filter);
            $this->getJson(route('admin.schedules.show', [$reservation->schedule, ...$filter]))->assertUnprocessable()->assertJsonValidationErrors($field);
            $this->getJson(route('admin.reservations.show', [$reservation, ...$filter]))->assertUnprocessable()->assertJsonValidationErrors($field);
        }
    }
}
