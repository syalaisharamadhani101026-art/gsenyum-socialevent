<?php

namespace Tests\Feature;

use App\Models\EventMaster;
use App\Models\EventSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomerPagesTest extends TestCase
{
    use LazilyRefreshDatabase;

    public static function customerPages(): array
    {
        return [
            'home' => ['/', 'Momen istimewa,'],
            'catalog' => ['/acara', 'Social Event Terdekat'],
            'detail' => ['/acara/royal-javanese-heritage-gala-dinner', 'Sebuah momen untuk dikenang'],
        ];
    }

    #[DataProvider('customerPages')]
    public function test_public_pages_use_direct_local_assets(string $url, string $heading): void
    {
        $this->seedPublicSchedules();
        $this->get($url)->assertOk()->assertSee($heading)
            ->assertSee('/css/app.css')->assertSee('/js/app.js')
            ->assertSee('logo-grand-senyum.png')->assertSee('Social Event')
            ->assertDontSee('/build/assets/')->assertDontSee('@vite');
    }

    public function test_catalog_links_to_each_detail_with_matching_data(): void
    {
        $this->seedPublicSchedules();
        $response = $this->get('/acara');

        $response->assertOk()->assertSee('2 acara ditemukan')
            ->assertSee('/acara/royal-javanese-heritage-gala-dinner')
            ->assertSee('/acara/workshop-seni-tulis-royal-high-tea')
            ->assertDontSee('/acara/acoustic-sunset-soiree-barbeque')
            ->assertSee('Rp350.000')->assertDontSee('Pendaftaran Ditutup')->assertSee('Kuota terbatas');
    }

    public function test_unknown_event_returns_a_useful_404(): void
    {
        $this->get('/acara/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }

    public function test_catalog_filters_by_title_case_insensitively(): void
    {
        $this->seedPublicSchedules();
        $this->get('/acara?q=WORKSHOP')->assertOk()->assertSee('1 acara ditemukan')
            ->assertSee('Workshop Seni Tulis')->assertDontSee('Malam Perjamuan Ageng:');
    }

    public function test_catalog_explains_empty_results_and_escapes_search_input(): void
    {
        $query = '<script>alert(1)</script>';

        $this->get('/acara?'.http_build_query(['q' => $query]))->assertOk()
            ->assertSee('Acara belum ditemukan')->assertSee($query)
            ->assertDontSee($query, false)->assertSee('Tampilkan Semua Acara');
    }

    public function test_invalid_search_input_is_rejected(): void
    {
        $this->from('/acara')->get('/acara?'.http_build_query(['q' => ['invalid']]))
            ->assertRedirect('/acara')->assertSessionHasErrors('q');
    }

    public function test_detail_shows_price_quota_and_reservation_link(): void
    {
        $this->seedPublicSchedules();
        $this->get('/acara/royal-javanese-heritage-gala-dinner')->assertOk()
            ->assertSee('Rp350.000')->assertSee('31 tiket')
            ->assertSee('Senin, 23 November 2026')->assertSee('18.30 – 21.30 WIB')
            ->assertSee('Reservasi Sekarang')->assertSee('/acara/royal-javanese-heritage-gala-dinner/reservasi');
    }

    public function test_started_or_past_events_show_zero_available_tickets_even_with_remaining_capacity(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 13:00:00', 'Asia/Jakarta'));
        $schedule = EventSchedule::factory()->published()->create([
            'slug' => 'creative-flower-october',
            'title' => 'Creative Flower Arrangement',
            'date' => '2026-10-08',
            'start_time' => '18:00',
            'end_time' => '20:00',
            'capacity' => 30,
        ]);

        $this->assertSame(30, $schedule->availableSeats());
        $this->assertSame(0, $schedule->publicAvailableSeats());
        $this->get('/acara/'.$schedule->slug)->assertOk()
            ->assertSee('30 tiket · 0 tersedia')
            ->assertSee('Kuota Tidak Tersedia')
            ->assertDontSee('Reservasi Sekarang');
        $this->get('/acara/'.$schedule->slug.'/reservasi')->assertOk()
            ->assertSee('Kuota sedang tidak tersedia');
        $this->postJson(route('event-help'), ['message' => 'Kuota', 'context_slug' => $schedule->slug])->assertOk()
            ->assertJsonPath('events.0.available', 0)
            ->assertJsonPath('events.0.reservation_url', null);
    }

    private function seedPublicSchedules(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-08 10:00:00', 'Asia/Jakarta'));
        $master = EventMaster::factory()->create();
        EventSchedule::factory()->for($master, 'master')->published()->create([
            'slug' => 'royal-javanese-heritage-gala-dinner',
            'title' => 'Malam Perjamuan Ageng: Royal Javanese Heritage Gala Dinner',
            'capacity' => 31,
        ]);
        EventSchedule::factory()->for($master, 'master')->published()->create([
            'slug' => 'workshop-seni-tulis-royal-high-tea', 'title' => 'Workshop Seni Tulis & Royal High Tea',
            'price' => 225000, 'capacity' => 2, 'date' => '2026-11-24',
        ]);
        EventSchedule::factory()->for($master, 'master')->closed()->create([
            'slug' => 'acoustic-sunset-soiree-barbeque', 'title' => 'Acoustic Sunset Soirée & Barbeque',
            'price' => 185000, 'date' => '2026-12-09',
        ]);
    }
}
