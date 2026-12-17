<?php

namespace Tests\Feature;

use App\Models\EventCategory;
use App\Models\EventMaster;
use App\Models\EventMasterCost;
use App\Models\EventSchedule;
use App\Models\EventScheduleCost;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class EventManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function categoryId(string $name): int
    {
        return (EventCategory::where('name_key', EventCategory::nameKey($name))->first()
            ?? EventCategory::factory()->create(['name' => $name]))->id;
    }

    public function test_master_and_two_schedules_keep_independent_snapshots_after_edits(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->post('/admin/master-acara', [
            'title' => 'Perjamuan Awal', 'event_category_id' => $this->categoryId('Budaya'), 'description' => 'Deskripsi awal.',
            'costs' => [['name' => 'Konsumsi', 'amount' => 1000000], ['name' => 'Dekorasi', 'amount' => 250000]],
        ])->assertRedirectToRoute('admin.masters.index')->assertSessionHasNoErrors();
        $master = EventMaster::with('costs')->firstOrFail();

        $this->post('/admin/jadwal-acara', $this->scheduleInput($master))
            ->assertRedirectToRoute('admin.schedules.index')->assertSessionHasNoErrors();
        $first = EventSchedule::with('costs')->firstOrFail();
        $this->post('/admin/jadwal-acara', [...$this->scheduleInput($master), 'date' => '2026-12-01'])
            ->assertRedirectToRoute('admin.schedules.index')->assertSessionHasNoErrors();
        $second = EventSchedule::with('costs')->latest('id')->firstOrFail();

        $this->assertSame('draft', $first->status);
        $this->assertNotSame($first->slug, $second->slug);
        $this->put('/admin/jadwal-acara/'.$first->id, [
            ...$this->scheduleInput($master),
            'costs' => $first->costs->map(fn ($cost): array => ['id' => $cost->id, 'amount' => 700000])->all(),
        ])->assertSessionHasNoErrors()->assertRedirectToRoute('admin.schedules.index');
        $this->assertSame([700000, 700000], $first->fresh()->costs->pluck('amount')->all());
        $this->assertSame([1000000, 250000], $second->fresh()->costs->pluck('amount')->all());
        $this->assertSame([1000000, 250000], $master->fresh()->costs->pluck('amount')->all());

        $this->put('/admin/master-acara/'.$master->id, [
            'title' => 'Perjamuan Terbaru', 'event_category_id' => $this->categoryId('Kuliner'), 'description' => 'Deskripsi terbaru.',
            'costs' => [['name' => 'Menu Baru', 'amount' => 2000000]],
        ])->assertSessionHasNoErrors()->assertRedirectToRoute('admin.masters.index');

        $this->assertSame('Perjamuan Awal', $first->fresh()->title);
        $this->assertSame('Deskripsi awal.', $second->fresh()->description);
        $this->assertSame('Budaya', $second->fresh()->category);
        $this->assertSame(['Konsumsi', 'Dekorasi'], $first->fresh()->costs->pluck('name')->all());
        $this->assertSame([700000, 700000], $first->fresh()->costs->pluck('amount')->all());
        $this->get('/admin/jadwal-acara/'.$first->id.'/edit')->assertOk()
            ->assertSee('Perjamuan Awal')->assertSee('700.000')->assertDontSee('Perjamuan Terbaru');

        $this->post('/admin/jadwal-acara', $this->scheduleInput($master->fresh()->load('costs')))->assertSessionHasNoErrors();
        $third = EventSchedule::with('costs')->latest('id')->firstOrFail();
        $this->assertSame('Perjamuan Terbaru', $third->title);
        $this->assertSame([2000000], $third->costs->pluck('amount')->all());
        $this->assertDatabaseCount('event_schedules', 3);
    }

    public function test_draft_publish_and_close_control_customer_visibility_and_search(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-08 10:00:00', 'Asia/Jakarta'));
        $schedule = EventSchedule::factory()->create(['title' => 'Gala Spesial']);
        $this->get('/')->assertOk()->assertDontSee('Gala Spesial');
        $this->get('/acara')->assertOk()->assertSee('Belum ada acara yang bisa dipesan bulan ini.')->assertDontSee('Gala Spesial');
        $this->get('/acara/'.$schedule->slug)->assertNotFound();

        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/jadwal-acara/'.$schedule->id.'/publikasikan', ['confirm' => 1])
            ->assertRedirectToRoute('admin.schedules.index')->assertSessionHasNoErrors();

        $this->get('/')->assertOk()->assertSee('Gala Spesial');
        $this->get('/acara?q=GALA')->assertOk()->assertSee('1 acara ditemukan')->assertSee('Gala Spesial');
        $this->get('/acara/'.$schedule->slug)->assertOk()->assertSee('Tayang')->assertSee('Rp350.000');
        $this->post('/admin/jadwal-acara/'.$schedule->id.'/tutup-pendaftaran', ['confirm' => 1])
            ->assertRedirectToRoute('admin.schedules.index')->assertSessionHasNoErrors();

        $this->get('/acara')->assertOk()->assertDontSee('Gala Spesial')->assertSee('Belum ada acara yang bisa dipesan bulan ini.');
        $this->get('/acara/'.$schedule->slug)->assertOk()->assertSee('Pendaftaran Ditutup')->assertSee('disabled', false);
        $this->assertSame('closed', $schedule->fresh()->status);
    }

    public function test_public_details_keep_snapshot_after_master_changes_and_do_not_expose_estimates(): void
    {
        $master = EventMaster::factory()->has(EventMasterCost::factory(), 'costs')->create();
        $this->actingAs(User::factory()->admin()->create())->post('/admin/jadwal-acara', $this->scheduleInput($master))->assertSessionHasNoErrors();
        $schedule = EventSchedule::firstOrFail();
        $schedule->costs()->first()->update(['name' => 'RAHASIA BIAYA INTERNAL', 'amount' => 87654321]);
        $this->post('/admin/jadwal-acara/'.$schedule->id.'/publikasikan', ['confirm' => 1])->assertSessionHasNoErrors();
        $master->update(['title' => 'Master Berubah', 'description' => 'Jangan tampil di jadwal lama.']);

        $this->get('/acara/'.$schedule->slug)->assertOk()->assertSee($schedule->title)->assertSee($schedule->description)
            ->assertDontSee('Master Berubah')->assertDontSee('Jangan tampil di jadwal lama.')
            ->assertDontSee('RAHASIA BIAYA INTERNAL')->assertDontSee('87654321');
    }

    public function test_admin_forms_and_lists_render_existing_values_and_empty_states(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/admin/master-acara')->assertOk()->assertSee('Belum ada master acara');
        $this->get('/admin/master-acara/create')->assertOk()->assertSee('Tambah Biaya');
        $this->get('/admin/jadwal-acara')->assertOk()->assertSee('Belum ada jadwal acara');
        $this->get('/admin/jadwal-acara/create')->assertOk()->assertSee('Buat Master Acara');
        $master = EventMaster::factory()->has(EventMasterCost::factory()->state(['amount' => 765432]), 'costs')->create();

        $this->get('/admin/master-acara/'.$master->id.'/edit')->assertOk()->assertSee($master->title)->assertSee('765.432');
        $this->get('/admin/master-acara')->assertOk()->assertSee($master->title)->assertSee('765.432');
        $this->get('/admin/jadwal-acara/create?master_id='.$master->id)->assertOk()->assertSee($master->title)->assertSee('765.432');
        $schedule = EventSchedule::factory()->for($master, 'master')->create();
        $this->get('/admin/jadwal-acara/'.$schedule->id.'/edit')->assertOk()->assertSee('18:30')->assertSee('350.000');
        $this->get('/admin/jadwal-acara')->assertOk()->assertSee($schedule->title)->assertSee('Draf')->assertSee('Publikasikan');
    }

    public function test_master_can_remove_all_standard_costs_without_changing_schedule_costs(): void
    {
        $master = EventMaster::factory()->has(EventMasterCost::factory(), 'costs')->create();
        $this->actingAs(User::factory()->admin()->create())->post('/admin/jadwal-acara', $this->scheduleInput($master))->assertSessionHasNoErrors();

        $this->put('/admin/master-acara/'.$master->id, [...$master->only('title', 'description'), 'event_category_id' => $this->categoryId($master->category)])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('event_master_costs', 0);
        $this->assertDatabaseCount('event_schedule_costs', 1);
        $this->post('/admin/jadwal-acara', $this->scheduleInput($master->fresh()))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('event_schedules', 2);
        $this->assertSame(0, EventSchedule::latest('id')->firstOrFail()->costs()->count());
    }

    public function test_untrusted_snapshot_status_and_slug_are_not_accepted_from_schedule_form(): void
    {
        $master = EventMaster::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->post('/admin/jadwal-acara', [
            ...$this->scheduleInput($master), 'title' => 'Injected', 'status' => 'published', 'slug' => 'injected',
        ])->assertSessionHasNoErrors();

        $schedule = EventSchedule::firstOrFail();
        $this->assertSame($master->title, $schedule->title);
        $this->assertSame('draft', $schedule->status);
        $this->assertNotSame('injected', $schedule->slug);
        $this->put('/admin/jadwal-acara/'.$schedule->id, [
            ...$this->scheduleInput($master), 'status' => 'published', 'title' => 'Injected', 'event_master_id' => 999,
        ])->assertSessionHasNoErrors();
        $this->assertSame('draft', $schedule->fresh()->status);
        $this->assertSame($master->id, $schedule->fresh()->event_master_id);
        $this->assertSame($schedule->slug, $schedule->fresh()->slug);
    }

    public function test_missing_foreign_or_stale_cost_rows_are_rejected(): void
    {
        $master = EventMaster::factory()->has(EventMasterCost::factory(), 'costs')->create();
        $foreign = EventMasterCost::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/admin/jadwal-acara', [...$this->scheduleInput($master), 'costs' => []])->assertSessionHasErrors('costs');
        $this->post('/admin/jadwal-acara', [...$this->scheduleInput($master), 'costs' => [['id' => $foreign->id, 'amount' => 100]]])
            ->assertSessionHasErrors('costs');
        $staleInput = $this->scheduleInput($master);
        $this->put('/admin/master-acara/'.$master->id, [
            ...$master->only('title', 'description'), 'event_category_id' => $this->categoryId($master->category), 'costs' => [['name' => 'Baru', 'amount' => 50]],
        ])->assertSessionHasNoErrors();
        $this->post('/admin/jadwal-acara', $staleInput)->assertSessionHasErrors('costs');
        $this->assertDatabaseCount('event_schedules', 0);
    }

    public function test_editing_one_schedule_cannot_update_another_schedules_cost_id(): void
    {
        $first = EventSchedule::factory()->has(EventScheduleCost::factory(), 'costs')->create();
        $otherCost = EventScheduleCost::factory()->create(['amount' => 12345]);
        $originalLocation = $first->location;

        $this->actingAs(User::factory()->admin()->create())->put('/admin/jadwal-acara/'.$first->id, [
            ...$this->scheduleInput($first->master), 'location' => 'Tidak boleh disimpan',
            'costs' => [['id' => $otherCost->id, 'amount' => 0]],
        ])->assertSessionHasErrors('costs');

        $this->assertSame($originalLocation, $first->fresh()->location);
        $this->assertSame(12345, $otherCost->fresh()->amount);
        $this->assertSame(1000000, $first->fresh()->costs->first()->amount);
    }

    public function test_schedule_and_costs_are_rolled_back_together_on_insert_failure(): void
    {
        $master = EventMaster::factory()->has(EventMasterCost::factory(), 'costs')->create();
        $failure = new RuntimeException('Simulated estimate storage failure');
        Exceptions::fake();
        Event::listen('eloquent.creating: '.EventScheduleCost::class, function () use ($failure): void {
            throw $failure;
        });

        try {
            $this->actingAs(User::factory()->admin()->create())->post('/admin/jadwal-acara', $this->scheduleInput($master))->assertStatus(500);
            $this->assertDatabaseCount('event_schedules', 0);
            $this->assertDatabaseCount('event_schedule_costs', 0);
            $this->assertDatabaseCount('event_master_costs', 1);
            Exceptions::assertReported(fn (RuntimeException $reported): bool => $reported === $failure);
        } finally {
            Event::forget('eloquent.creating: '.EventScheduleCost::class);
        }
    }

    public function test_schedule_and_cost_edits_are_rolled_back_together_on_failure(): void
    {
        $schedule = EventSchedule::factory()->has(EventScheduleCost::factory(), 'costs')->create();
        $failure = new RuntimeException('Simulated estimate update failure');
        Exceptions::fake();
        Event::listen('eloquent.updating: '.EventScheduleCost::class, function () use ($failure): void {
            throw $failure;
        });

        try {
            $this->actingAs(User::factory()->admin()->create())->put('/admin/jadwal-acara/'.$schedule->id, [
                ...$this->scheduleInput($schedule->master), 'location' => 'Lokasi baru',
                'costs' => [['id' => $schedule->costs->first()->id, 'amount' => 0]],
            ])->assertStatus(500);
            $this->assertSame('Ballroom Senyum', $schedule->fresh()->location);
            $this->assertSame(1000000, $schedule->fresh()->costs->first()->amount);
            Exceptions::assertReported(fn (RuntimeException $reported): bool => $reported === $failure);
        } finally {
            Event::forget('eloquent.updating: '.EventScheduleCost::class);
        }
    }

    public function test_status_changes_require_confirmation_and_only_allow_forward_transitions(): void
    {
        $schedule = EventSchedule::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/admin/jadwal-acara/'.$schedule->id.'/publikasikan')->assertSessionHasErrors('confirm');
        $this->assertSame('draft', $schedule->fresh()->status);
        $this->post('/admin/jadwal-acara/'.$schedule->id.'/tutup-pendaftaran', ['confirm' => 1])->assertSessionHasErrors('status');
        $this->post('/admin/jadwal-acara/'.$schedule->id.'/publikasikan', ['confirm' => 1])->assertSessionHasNoErrors();
        $this->post('/admin/jadwal-acara/'.$schedule->id.'/publikasikan', ['confirm' => 1])->assertSessionHasErrors('status');
        $this->post('/admin/jadwal-acara/'.$schedule->id.'/tutup-pendaftaran', ['confirm' => 1])->assertSessionHasNoErrors();
        $this->post('/admin/jadwal-acara/'.$schedule->id.'/publikasikan', ['confirm' => 1])->assertSessionHasErrors('status');
        $this->assertSame('closed', $schedule->fresh()->status);
    }

    public function test_search_treats_sql_wildcards_literally_and_paginates(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-08 10:00:00', 'Asia/Jakarta'));
        EventSchedule::factory()->published()->count(13)->create(['title' => 'Gala Umum']);
        EventSchedule::factory()->published()->create(['title' => 'Gala Diskon 10%_Spesial']);

        $this->get('/acara?q='.urlencode('%_'))->assertOk()->assertSee('1 acara ditemukan')
            ->assertSee('Gala Diskon 10%_Spesial')->assertDontSee('Gala Umum');
        $this->get('/acara?q=Gala')->assertOk()->assertSee('14 acara ditemukan')->assertSee('Halaman 1 dari 2')->assertSee('q=Gala');
        $this->get('/acara?q=Gala&page=2')->assertOk()->assertSee('Halaman 2 dari 2');
    }

    public function test_database_content_is_escaped_in_admin_and_customer_pages(): void
    {
        $dangerous = '<script>alert(123)</script>';
        $master = EventMaster::factory()->create(['title' => $dangerous]);
        $schedule = EventSchedule::factory()->published()->create(['title' => $dangerous, 'description' => $dangerous, 'location' => $dangerous]);

        $this->actingAs(User::factory()->admin()->create())->get('/admin/master-acara')->assertOk()->assertSee($dangerous)->assertDontSee($dangerous, false);
        $this->get('/admin/master-acara/'.$master->id.'/edit')->assertOk()->assertSee($dangerous)->assertDontSee($dangerous, false);
        $this->get('/acara/'.$schedule->slug)->assertOk()->assertSee($dangerous)->assertDontSee($dangerous, false);
    }

    public function test_removed_cost_rows_keep_their_distinct_values_after_validation_failure(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->from('/admin/master-acara/create')
            ->post('/admin/master-acara', [
                'title' => '', 'event_category_id' => $this->categoryId('Budaya'), 'description' => 'Deskripsi',
                'costs' => [1 => ['name' => 'Menu Pertama', 'amount' => 123], 2 => ['name' => 'Menu Kedua', 'amount' => 456]],
            ])->assertSessionHasErrors(['title' => 'Judul wajib diisi.']);

        $this->get('/admin/master-acara/create')->assertOk()
            ->assertSee('name="costs[0][name]" type="text" value="Menu Pertama"', false)
            ->assertSee('name="costs[1][name]" type="text" value="Menu Kedua"', false)
            ->assertSee('value="456"', false);
    }

    public function test_zero_estimates_free_tickets_and_long_transliterated_titles_are_supported(): void
    {
        $master = EventMaster::factory()->has(EventMasterCost::factory()->state(['amount' => 0]), 'costs')
            ->create(['title' => str_repeat('ß', 200)]);

        $this->actingAs(User::factory()->admin()->create())->post('/admin/jadwal-acara', [
            ...$this->scheduleInput($master), 'price' => 0, 'capacity' => 1,
        ])->assertSessionHasNoErrors()->assertRedirectToRoute('admin.schedules.index');
        $schedule = EventSchedule::firstOrFail();
        $this->assertLessThanOrEqual(255, strlen($schedule->slug));
        $this->assertSame(0, $schedule->price);
        $this->assertSame(0, $schedule->costs->first()->amount);
    }

    public function test_management_mutations_require_csrf_tokens(): void
    {
        $schedule = EventSchedule::factory()->create();
        $this->actingAs(User::factory()->admin()->create());
        $this->app['env'] = 'local';

        $this->post('/admin/master-acara', ['title' => 'Tidak boleh dibuat'])->assertStatus(419);
        $this->post('/admin/jadwal-acara', $this->scheduleInput($schedule->master))->assertStatus(419);
        $this->post('/admin/jadwal-acara/'.$schedule->id.'/publikasikan', ['confirm' => 1])->assertStatus(419);
        $this->assertDatabaseCount('event_schedules', 1);
        $this->assertSame('draft', $schedule->fresh()->status);
    }

    public function test_invalid_master_selection_returns_to_a_usable_form(): void
    {
        $this->actingAs(User::factory()->admin()->create())->from('/admin/jadwal-acara/create')
            ->post('/admin/jadwal-acara', [
                'event_master_id' => ['invalid'], 'date' => '2026-11-23',
                'start_time' => '18:30', 'end_time' => '21:30', 'location' => 'Ballroom',
                'price' => 0, 'capacity' => 1,
            ])->assertSessionHasErrors('event_master_id');

        $this->get('/admin/jadwal-acara/create')->assertOk()->assertSee('Pilih Acara');
    }

    public static function invalidMasterInput(): array
    {
        return [
            'required fields' => [['title' => '', 'event_category_id' => '', 'description' => ''], 'title'],
            'title too long' => [['title' => str_repeat('a', 201)], 'title'],
            'category does not exist' => [['event_category_id' => 999999], 'event_category_id'],
            'description too long' => [['description' => str_repeat('a', 20001)], 'description'],
            'unapproved image' => [['image' => 'https://outside.test/image.png'], 'image'],
            'cost list scalar' => [['costs' => 'invalid'], 'costs'],
            'cost name missing' => [['costs' => [['name' => '', 'amount' => 0]]], 'costs.0.name'],
            'cost negative' => [['costs' => [['name' => 'Test', 'amount' => -1]]], 'costs.0.amount'],
            'cost decimal' => [['costs' => [['name' => 'Test', 'amount' => '10.5']]], 'costs.0.amount'],
            'cost too large' => [['costs' => [['name' => 'Test', 'amount' => '1000000000000']]], 'costs.0.amount'],
            'cost unknown key' => [['costs' => [['name' => 'Test', 'amount' => 1, 'paid' => true]]], 'costs.0'],
            'too many rows' => [['costs' => array_fill(0, 51, ['name' => 'Test', 'amount' => 0])], 'costs'],
        ];
    }

    #[DataProvider('invalidMasterInput')]
    public function test_master_validation_prevents_invalid_data(array $overrides, string $field): void
    {
        $this->actingAs(User::factory()->admin()->create())->post('/admin/master-acara', [
            ...['title' => 'Acara', 'event_category_id' => $this->categoryId('Budaya'), 'description' => 'Deskripsi'], ...$overrides,
        ])->assertSessionHasErrors($field);
        $this->assertDatabaseCount('event_masters', 0);
        $this->assertDatabaseCount('event_master_costs', 0);
    }

    public static function invalidScheduleInput(): array
    {
        return [
            'missing master' => [['event_master_id' => ''], 'event_master_id'],
            'missing master record' => [['event_master_id' => 999999], 'event_master_id'],
            'invalid date' => [['date' => '2026-02-30'], 'date'],
            'date out of range' => [['date' => '0999-01-01'], 'date'],
            'missing date' => [['date' => ''], 'date'],
            'invalid start time' => [['start_time' => '25:00'], 'start_time'],
            'same end time' => [['end_time' => '18:30'], 'end_time'],
            'earlier end time' => [['end_time' => '17:30'], 'end_time'],
            'location missing' => [['location' => ''], 'location'],
            'price decimal' => [['price' => '100.50'], 'price'],
            'price negative' => [['price' => -1], 'price'],
            'price too large' => [['price' => '1000000000000'], 'price'],
            'capacity zero' => [['capacity' => 0], 'capacity'],
            'capacity decimal' => [['capacity' => '1.5'], 'capacity'],
            'capacity excessive' => [['capacity' => 1000001], 'capacity'],
            'cost negative' => [['costs' => [['id' => 1, 'amount' => -1]]], 'costs.0.amount'],
            'cost decimal' => [['costs' => [['id' => 1, 'amount' => '1.5']]], 'costs.0.amount'],
            'duplicate cost id' => [['costs' => [['id' => 1, 'amount' => 0], ['id' => 1, 'amount' => 0]]], 'costs.0.id'],
        ];
    }

    #[DataProvider('invalidScheduleInput')]
    public function test_schedule_validation_prevents_invalid_data(array $overrides, string $field): void
    {
        $master = EventMaster::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->post('/admin/jadwal-acara', [...$this->scheduleInput($master), ...$overrides])
            ->assertSessionHasErrors($field);
        $this->assertDatabaseCount('event_schedules', 0);
        $this->assertDatabaseCount('event_schedule_costs', 0);
    }

    public static function managementEndpoints(): array
    {
        return [
            'master list' => ['GET', '/admin/master-acara'],
            'master create' => ['GET', '/admin/master-acara/create'],
            'master store' => ['POST', '/admin/master-acara'],
            'master edit' => ['GET', '/admin/master-acara/{master}/edit'],
            'master update' => ['PUT', '/admin/master-acara/{master}'],
            'schedule list' => ['GET', '/admin/jadwal-acara'],
            'schedule create' => ['GET', '/admin/jadwal-acara/create'],
            'schedule store' => ['POST', '/admin/jadwal-acara'],
            'schedule edit' => ['GET', '/admin/jadwal-acara/{schedule}/edit'],
            'schedule update' => ['PUT', '/admin/jadwal-acara/{schedule}'],
            'schedule publish' => ['POST', '/admin/jadwal-acara/{schedule}/publikasikan'],
            'schedule close' => ['POST', '/admin/jadwal-acara/{schedule}/tutup-pendaftaran'],
        ];
    }

    #[DataProvider('managementEndpoints')]
    public function test_management_requires_login(string $method, string $path): void
    {
        $schedule = EventSchedule::factory()->create();
        $path = str_replace(['{master}', '{schedule}'], [$schedule->event_master_id, $schedule->id], $path);

        $this->call($method, $path)->assertRedirectToRoute('admin.login');
        $this->assertSame('draft', $schedule->fresh()->status);
    }

    #[DataProvider('managementEndpoints')]
    public function test_management_rejects_non_admin(string $method, string $path): void
    {
        $schedule = EventSchedule::factory()->create();
        $path = str_replace(['{master}', '{schedule}'], [$schedule->event_master_id, $schedule->id], $path);

        $this->actingAs(User::factory()->create())->call($method, $path)->assertForbidden();
        $this->assertSame('draft', $schedule->fresh()->status);
    }

    private function scheduleInput(EventMaster $master): array
    {
        return [
            'event_master_id' => $master->id, 'date' => '2026-11-23', 'start_time' => '18:30', 'end_time' => '21:30',
            'location' => 'Ballroom Senyum', 'price' => 350000, 'capacity' => 80,
            'costs' => $master->costs->map(fn ($cost): array => ['id' => $cost->id, 'amount' => $cost->amount])->all(),
        ];
    }
}
