<?php

namespace Tests\Feature;

use App\Models\EventMaster;
use App\Models\EventMasterCost;
use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ScheduleManagementRevisionTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function document(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);

        return new DOMXPath($document);
    }

    public function test_schedule_pages_have_one_main_heading_and_keep_existing_routes_and_active_navigation(): void
    {
        $schedule = EventSchedule::factory()->create(['title' => 'Gala Budaya']);
        $this->actingAs(User::factory()->admin()->create());
        foreach ([
            [route('admin.schedules.index'), 'Penjualan Ticket Acara'],
            [route('admin.schedules.create', ['master_id' => $schedule->event_master_id]), 'Tambah Jadwal'],
            [route('admin.schedules.edit', $schedule), 'Edit Jadwal'],
            [route('admin.schedules.show', $schedule), 'Gala Budaya'],
        ] as [$url, $heading]) {
            $response = $this->get($url)->assertOk();
            $document = $this->document($response->getContent());
            $this->assertCount(1, $document->query('//h1'));
            $this->assertSame($heading, $document->evaluate('string(//main//h1)'));
            $this->assertCount(0, $document->query('//header//h1'));
            $this->assertCount(1, $document->query('//nav[@class="admin-navigation"]/a[@aria-current="page"][@href="'.route('admin.schedules.index').'"]'));
            $response->assertSee('Penjualan Ticket Acara');
        }
        $this->get(route('admin.masters.index'))->assertOk()->assertSee('<h1>Master Acara</h1>', false);
    }

    public function test_compact_list_uses_accessible_icons_and_preserves_each_status_action(): void
    {
        $schedules = [EventSchedule::factory()->create(), EventSchedule::factory()->published()->create(),
            EventSchedule::factory()->closed()->create(), EventSchedule::factory()->closed()->create(['completed_at' => now(), 'occurred_on' => '2026-11-01'])];
        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.schedules.index'))->assertOk();
        $document = $this->document($response->getContent());
        foreach ($schedules as $index => $schedule) {
            $row = $document->query('//tr[td//a[@href="'.route('admin.schedules.show', $schedule).'"]]')->item(0);
            $this->assertNotNull($row);
            $icons = $document->query('.//div[@class="table-actions"]//a | .//div[@class="table-actions"]//button', $row);
            $this->assertCount([3, 4, 3, 2][$index], $icons);
            foreach ($icons as $icon) {
                $this->assertSame('', trim($icon->textContent));
                $this->assertNotSame('', $icon->getAttribute('aria-label'));
                $this->assertNotSame('', $icon->getAttribute('title'));
                $this->assertCount(1, $document->query('.//*[local-name()="svg"][@width="16"][@height="16"]', $icon));
            }
            $this->assertCount($index < 2 ? 1 : 0, $document->query('.//form[@data-confirm-title]//input[@name="confirm"][@value="1"]', $row));
            $this->assertCount(0, $document->query('./td[1]/strong', $row));
        }
        $this->assertCount(1, $document->query('//div[@class="table-scroll"][@tabindex="0"]//table[contains(@class,"schedule-management-table")]'));
    }

    public function test_detail_lists_unpaid_expired_and_paid_reservations_once_and_uses_latest_payment_status(): void
    {
        $this->freezeTime();
        $schedule = EventSchedule::factory()->published()->create();
        $pending = Reservation::factory()->for($schedule, 'schedule')->create(['buyer_name' => 'Pembeli Pending']);
        $expired = Reservation::factory()->for($schedule, 'schedule')->expired()->create(['buyer_name' => 'Pembeli Kedaluwarsa']);
        $paid = Reservation::factory()->for($schedule, 'schedule')->create(['buyer_name' => 'Pembeli Lunas', 'status' => 'confirmed', 'paid_at' => now()]);
        PaymentAttempt::factory()->for($paid)->create(['status' => 'failed']);
        PaymentAttempt::factory()->for($paid)->create(['status' => 'success', 'paid_at' => now(), 'verified_at' => now()]);
        $uncertain = Reservation::factory()->for($schedule, 'schedule')->create(['payment_hold' => true]);
        PaymentAttempt::factory()->for($uncertain)->create(['status' => 'unknown']);
        $other = Reservation::factory()->create(['buyer_name' => 'Pembeli Jadwal Lain']);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.schedules.show', $schedule))
            ->assertOk()->assertDontSee($other->buyer_name)->assertDontSee('Status Posting Jurnal')->assertDontSee('Proses Ulang Jurnal')
            ->assertViewHas('reservations', fn ($items): bool => $items->total() === 4);
        $document = $this->document($response->getContent());
        $this->assertCount(4, $document->query('//table[contains(@class,"schedule-reservations-table")]/tbody/tr'));
        foreach ([[$pending, 'Menunggu Pembayaran'], [$expired, 'Kedaluwarsa'], [$paid, 'Berhasil'], [$uncertain, 'Status Belum Pasti']] as [$reservation, $label]) {
            $row = $document->query('//tr[td[1][text()="'.$reservation->code.'"]]')->item(0);
            $this->assertNotNull($row);
            $this->assertStringContainsString($label, $document->evaluate('string(./td[5])', $row));
            $this->assertSame(route('admin.reservations.show', $reservation), $document->evaluate('string(./td[6]//a/@href)', $row));
        }
        $paidRow = $document->query('//tr[td[1][text()="'.$paid->code.'"]]')->item(0);
        $this->assertStringContainsString('Sandbox', $document->evaluate('string(./td[5])', $paidRow));
        $this->assertStringNotContainsString('Gagal', $document->evaluate('string(./td[5])', $paidRow));
    }

    public function test_search_is_scoped_to_this_schedule_and_pagination_keeps_the_search(): void
    {
        $schedule = EventSchedule::factory()->create();
        Reservation::factory()->for($schedule, 'schedule')->count(17)->create(['buyer_name' => 'Ayu Demo']);
        $other = Reservation::factory()->create(['buyer_name' => 'Ayu Demo Luar']);
        $this->actingAs(User::factory()->admin()->create());
        $response = $this->get(route('admin.schedules.show', [$schedule, 'q' => 'Ayu']))->assertOk()->assertDontSee($other->code)
            ->assertViewHas('reservations', fn ($items): bool => $items->total() === 17 && $items->count() === 15);
        $document = $this->document($response->getContent());
        $url = $document->evaluate('string(//nav[@class="pagination"]/a[last()]/@href)');
        $this->assertStringContainsString('q=Ayu', $url);
        $this->assertStringContainsString('page=2', $url);
        $second = $this->get($url)->assertOk()->assertDontSee($other->code)
            ->assertViewHas('reservations', fn ($items): bool => $items->count() === 2);
        $reservation = $second->viewData('reservations')->first();
        $this->get(route('admin.schedules.show', [$schedule, 'q' => $reservation->code]))->assertOk()
            ->assertViewHas('reservations', fn ($items): bool => $items->total() === 1 && $items->first()->id === $reservation->id);
        $this->get(route('admin.schedules.show', [$schedule, 'q' => 'tidak cocok']))->assertOk()->assertSee('Tidak ada reservasi yang cocok')
            ->assertViewHas('reservations', fn ($items): bool => $items->total() === 0);
        $empty = EventSchedule::factory()->create();
        $this->get(route('admin.schedules.show', $empty))->assertOk()->assertSee('Belum ada reservasi pada acara ini');
    }

    public function test_paginated_payment_statuses_are_eager_loaded_with_one_payment_query(): void
    {
        $schedule = EventSchedule::factory()->create();
        $reservations = Reservation::factory()->for($schedule, 'schedule')->count(15)->create();
        foreach ($reservations as $reservation) {
            PaymentAttempt::factory()->for($reservation)->count(2)->create();
        }
        $this->actingAs(User::factory()->admin()->create());
        DB::enableQueryLog();
        try {
            $this->get(route('admin.schedules.show', $schedule))->assertOk();
            $queries = collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], 'payment_attempts'));
            $this->assertCount(1, $queries->filter(fn (array $query): bool => str_contains($query['query'], 'latestOfMany')));
            $this->assertLessThanOrEqual(6, $queries->count(), 'Query pembayaran tidak boleh bertambah mengikuti jumlah reservasi pada halaman.');
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }

    private function input(EventMaster $master): array
    {
        return ['event_master_id' => $master->id, 'date' => '2026-11-20', 'start_time' => '09:00', 'end_time' => '18:30',
            'location' => 'Ballroom', 'price' => '400.000', 'capacity' => 30,
            'costs' => $master->costs->map(fn ($cost): array => ['id' => $cost->id, 'amount' => '900.000'])->all()];
    }

    public function test_schedule_stores_24_hour_times_and_formatted_price_and_reopens_saved_values(): void
    {
        $master = EventMaster::factory()->has(EventMasterCost::factory()->state(['amount' => 900000]), 'costs')->create();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.schedules.create', ['master_id' => $master->id]))
            ->assertOk()->assertSee('Pilih Acara')->assertSee('Pilih acara...');
        $this->post(route('admin.schedules.store'), $this->input($master))->assertRedirectToRoute('admin.schedules.index')->assertSessionHasNoErrors();
        $schedule = EventSchedule::sole();
        $this->assertSame(400000, $schedule->price);
        $this->assertSame('09:00', substr($schedule->start_time, 0, 5));
        $this->assertSame('18:30', substr($schedule->end_time, 0, 5));
        $response = $this->get(route('admin.schedules.edit', $schedule))->assertOk();
        $document = $this->document($response->getContent());
        $this->assertCount(1, $document->query('//input[@name="start_time"][@type="text"][@value="09:00"][@pattern]'));
        $this->assertCount(1, $document->query('//input[@name="end_time"][@type="text"][@value="18:30"][@pattern]'));
        $this->assertCount(1, $document->query('//input[@name="price"][@type="text"][@data-rupiah-input][@value="400.000"]'));
        $data = [...$this->input($master), 'price' => '450.000', 'costs' => $schedule->costs->map(fn ($cost): array => ['id' => $cost->id, 'amount' => '850.000'])->all()];
        $this->put(route('admin.schedules.update', $schedule), $data)->assertSessionHasNoErrors();
        $this->assertSame(450000, $schedule->fresh()->price);
        $this->assertSame(850000, $schedule->fresh()->costs->first()->amount);
        $this->assertSame(900000, $master->fresh()->costs->first()->amount);
    }

    public function test_invalid_form_keeps_formatted_price_and_24_hour_values(): void
    {
        $master = EventMaster::factory()->create();
        $url = route('admin.schedules.create', ['master_id' => $master->id]);
        $this->actingAs(User::factory()->admin()->create())->from($url)
            ->post(route('admin.schedules.store'), [...$this->input($master), 'location' => ''])->assertRedirect($url);
        $response = $this->get($url)->assertOk();
        $document = $this->document($response->getContent());
        $this->assertSame('400.000', $document->evaluate('string(//input[@name="price"]/@value)'));
        $this->assertSame('09:00', $document->evaluate('string(//input[@name="start_time"]/@value)'));
        $this->assertSame('18:30', $document->evaluate('string(//input[@name="end_time"]/@value)'));
        $this->assertDatabaseCount('event_schedules', 0);
    }

    public static function invalidValues(): array
    {
        return [
            'malformed grouping' => ['price', '40.00'], 'decimal' => ['price', '400,50'],
            'negative' => ['price', '-1'], 'over maximum' => ['price', '1.000.000.000.000'],
            'boolean' => ['price', true], '24 hour overflow' => ['start_time', '24:00'],
            'AM PM' => ['start_time', '09:00 AM'], 'seconds' => ['start_time', '09:00:15'],
            'end before start' => ['end_time', '08:30'],
        ];
    }

    public static function validPrices(): array
    {
        return [['0', 0], ['1', 1], ['400000', 400000], ['999.999.999.999', 999999999999]];
    }

    #[DataProvider('validPrices')]
    public function test_price_boundaries_still_allow_free_tickets_and_the_original_maximum(string $price, int $expected): void
    {
        $master = EventMaster::factory()->create();
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.schedules.store'), [...$this->input($master), 'price' => $price])
            ->assertRedirectToRoute('admin.schedules.index')->assertSessionHasNoErrors();
        $this->assertSame($expected, EventSchedule::sole()->price);
    }

    #[DataProvider('invalidValues')]
    public function test_invalid_price_and_time_values_are_rejected_on_server(string $field, mixed $value): void
    {
        $master = EventMaster::factory()->create();
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.schedules.store'), [...$this->input($master), $field => $value])
            ->assertSessionHasErrors($field);
        $this->assertDatabaseCount('event_schedules', 0);
    }

    public function test_search_and_detail_stay_admin_only_and_escape_buyer_and_schedule_content(): void
    {
        $schedule = EventSchedule::factory()->create(['title' => '<script>alert(1)</script>']);
        $reservation = Reservation::factory()->for($schedule, 'schedule')->create(['buyer_name' => '<b>Privat</b>']);
        $url = route('admin.schedules.show', [$schedule, 'q' => 'Privat']);
        $this->get($url)->assertRedirectToRoute('admin.login');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk()->assertSee($schedule->title)->assertDontSee($schedule->title, false)
            ->assertSee($reservation->buyer_name)->assertDontSee($reservation->buyer_name, false);
        $this->getJson(route('admin.schedules.show', [$schedule, 'q' => ['bad']]))->assertUnprocessable()->assertJsonValidationErrors('q');
    }
}
