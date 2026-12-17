<?php

namespace Tests\Feature;

use App\Models\EventCategory;
use App\Models\EventMaster;
use App\Models\EventSchedule;
use Carbon\CarbonImmutable;
use Database\Seeders\TaCatalogDemoSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TaCatalogDemoTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-14 10:00:00', 'Asia/Jakarta'));
    }

    public function test_dry_run_does_not_write_and_apply_twice_keeps_four_bookable_schedules(): void
    {
        Mail::fake();
        Queue::fake();
        Http::preventStrayRequests();

        $this->artisan('demo:catalog-seed --dry-run')->assertSuccessful();
        $this->assertSame(0, EventSchedule::count());
        $this->assertSame(0, EventMaster::count());

        $this->artisan('demo:catalog-seed --apply')->assertSuccessful();
        $this->artisan('demo:catalog-seed --apply')->assertSuccessful();
        $this->assertSame(4, EventSchedule::count());
        $this->assertSame(4, EventMaster::count());
        $this->assertSame(4, EventSchedule::offeredToCustomer()->count());
        $this->get('/')->assertOk()->assertViewHas('events', fn ($events): bool => $events->count() === 4);
        $this->get('/acara')->assertOk()->assertViewHas('events', fn ($events): bool => $events->total() === 4);

        foreach ((new TaCatalogDemoSeeder)->fixtures() as $event) {
            $schedule = EventSchedule::where('slug', $event['slug'])->firstOrFail();
            $this->get('/acara?search='.urlencode($event['title']))->assertOk()->assertSee($event['title']);
            $this->get('/acara/'.$schedule->slug)->assertOk()->assertSee($event['title'])->assertSee('Rp');
            $this->get('/acara/'.$schedule->slug.'/reservasi')->assertOk();
            $this->assertSame($event['price'], $schedule->price);
            $this->assertSame($event['capacity'], $schedule->availableSeats());
        }

        Mail::assertNothingSent();
        Queue::assertNothingPushed();
        Http::assertNothingSent();
    }

    public function test_existing_master_is_reused_and_edited_fixture_is_not_overwritten(): void
    {
        $category = EventCategory::create(['name' => 'Kuliner']);
        $existingMaster = EventMaster::create([
            'title' => 'Coffee Brewing Class', 'event_category_id' => $category->id,
            'category' => $category->name, 'description' => 'Master lama milik pengguna',
            'image' => 'images/events/bistro-cafe.jpg',
        ]);
        $this->artisan('demo:catalog-seed --apply')->assertSuccessful();
        $schedule = EventSchedule::where('slug', TaCatalogDemoSeeder::PREFIX.'-coffee-brewing')->firstOrFail();
        $this->assertSame($existingMaster->id, $schedule->event_master_id);
        $this->assertSame('Master lama milik pengguna', $existingMaster->fresh()->description);
        $schedule->update(['price' => 210000]);

        $this->artisan('demo:catalog-seed --apply')->assertFailed();
        $this->assertSame(210000, $schedule->fresh()->price);
        $this->assertSame('Master lama milik pengguna', $existingMaster->fresh()->description);
        $this->assertSame(4, EventSchedule::count());
    }

    public function test_non_demo_environment_is_rejected_before_any_write(): void
    {
        app()->detectEnvironment(fn (): string => 'local');
        try {
            $this->artisan('demo:catalog-seed --apply')->assertFailed();
            $this->assertSame(0, EventSchedule::count());
        } finally {
            app()->detectEnvironment(fn (): string => 'testing');
        }
    }

    public function test_old_schedule_is_not_touched(): void
    {
        $this->artisan('demo:catalog-seed --apply')->assertSuccessful();
        $fixture = EventSchedule::firstOrFail();
        $old = EventSchedule::factory()->for($fixture->master, 'master')->create([
            'title' => 'Acara Oktober', 'date' => '2026-10-08',
        ]);

        $this->artisan('demo:catalog-seed --apply')->assertSuccessful();
        $this->assertSame('2026-10-08', $old->fresh()->date->format('Y-m-d'));
        $this->assertSame(5, EventSchedule::count());
    }
}
