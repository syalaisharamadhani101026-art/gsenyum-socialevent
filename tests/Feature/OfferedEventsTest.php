<?php

namespace Tests\Feature;

use App\Models\EventSchedule;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Models\User;
use App\Support\GeminiEventClassifier;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OfferedEventsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function clock(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-08 10:00:00', 'Asia/Jakarta'));
    }

    private function schedule(array $attributes = []): EventSchedule
    {
        return EventSchedule::factory()->published()->create(['title' => 'Gala Budaya', 'date' => '2026-11-14',
            'start_time' => '18:00', 'end_time' => '21:00', 'price' => 150000, 'capacity' => 5, ...$attributes]);
    }

    private function assertOffered(array $slugs): void
    {
        $this->get('/')->assertOk()->assertViewHas('events', fn ($events): bool => $events->pluck('slug')->all() === array_slice($slugs, 0, 4));
        $this->get('/acara')->assertOk()->assertViewHas('events', fn ($events): bool => $events->total() === count($slugs)
            && $events->getCollection()->pluck('slug')->all() === array_slice($slugs, 0, 12));
        $response = $this->postJson(route('event-help'), ['message' => 'ada acara yang sedang buka?'])->assertOk()
            ->assertJsonPath('intent', 'list')->assertJsonPath('fallback', false)->assertJsonPath('notice', null);
        $this->assertSame(array_slice($slugs, 0, 6), array_column($response->json('choices'), 'slug'));
        if ($slugs === []) {
            $response->assertJsonPath('message', 'Saat ini belum ada acara yang bisa dipesan bulan ini.');
        }
    }

    public static function eligibilityCases(): array
    {
        return [
            'future today' => [['date' => '2026-11-08', 'start_time' => '10:00:01'], true],
            'exact start' => [['date' => '2026-11-08', 'start_time' => '10:00:00'], false],
            'already started' => [['date' => '2026-11-08', 'start_time' => '09:00:00'], false],
            'last month' => [['date' => '2026-10-31'], false],
            'next month' => [['date' => '2026-12-01'], false],
            'draft' => [['status' => EventSchedule::DRAFT], false],
            'registration closed' => [['status' => EventSchedule::CLOSED], false],
            'full' => [['capacity' => 0], false],
        ];
    }

    #[DataProvider('eligibilityCases')]
    public function test_home_catalog_count_and_local_help_share_eligibility(array $attributes, bool $offered): void
    {
        $this->clock();
        config(['event_help.api_key' => null]);
        Http::preventStrayRequests();
        $schedule = $this->schedule($attributes);

        $this->assertOffered($offered ? [$schedule->slug] : []);
        if (! $offered) {
            $this->get('/')->assertSee('Belum ada acara yang bisa dipesan bulan ini.');
            $this->get('/acara')->assertSee('Belum ada acara yang bisa dipesan bulan ini.');
        }
        Http::assertNothingSent();
    }

    public static function availabilityQuestions(): array
    {
        $cases = [];
        foreach (['missing', 'active', 'http_error', 'timeout'] as $mode) {
            foreach (['ada acara yang sedang buka?', 'Event apa yang masih bisa dipesan?', 'Ada tiket yang masih tersedia?'] as $message) {
                $cases[$mode.' '.$message] = [$mode, $message];
            }
        }

        return $cases;
    }

    #[DataProvider('availabilityQuestions')]
    public function test_generic_availability_answers_before_gemini_with_live_laravel_facts(string $mode, string $message): void
    {
        $this->clock();
        config(['event_help.api_key' => $mode === 'missing' ? null : 'synthetic-gemini-test-key-only']);
        Http::preventStrayRequests();
        Http::fake([GeminiEventClassifier::ENDPOINT => $mode === 'timeout'
            ? fn () => throw new ConnectionException('synthetic timeout')
            : Http::response([], $mode === 'http_error' ? 503 : 200)]);
        $schedule = $this->schedule();
        Reservation::factory()->for($schedule, 'schedule')->create(['quantity' => 2]);

        $this->postJson(route('event-help'), ['message' => $message])->assertOk()
            ->assertJsonPath('intent', 'list')->assertJsonPath('fallback', false)->assertJsonPath('notice', null)
            ->assertJsonCount(1, 'choices')->assertJsonPath('choices.0.title', 'Gala Budaya')
            ->assertJsonPath('choices.0.price', 150000)->assertJsonPath('choices.0.price_label', 'Rp 150.000 per tiket')
            ->assertJsonPath('choices.0.available', 3)->assertJsonPath('choices.0.date_label', '14 November 2026')
            ->assertJsonPath('choices.0.url', route('events.show', $schedule->slug));
        Http::assertNothingSent();
    }

    public function test_wib_month_rollover_switches_all_three_surfaces_consistently(): void
    {
        config(['event_help.api_key' => null]);
        Http::preventStrayRequests();
        $this->travelTo(CarbonImmutable::parse('2026-11-30 16:59:58', 'UTC'));
        $november = $this->schedule(['date' => '2026-11-30', 'start_time' => '23:59:59']);
        $december = $this->schedule(['date' => '2026-12-01', 'start_time' => '00:00:01']);

        $this->assertOffered([$november->slug]);
        $this->travel(2)->seconds();
        $this->assertOffered([$december->slug]);
        Http::assertNothingSent();
    }

    public function test_active_paid_and_uncertain_holds_share_reservation_quota_rules(): void
    {
        $this->clock();
        config(['event_help.api_key' => null]);
        Http::preventStrayRequests();
        $schedule = $this->schedule();
        Reservation::factory()->for($schedule, 'schedule')->create(['quantity' => 2, 'status' => 'confirmed', 'expires_at' => now()->subDay()]);
        Reservation::factory()->for($schedule, 'schedule')->create(['quantity' => 1, 'payment_hold' => true, 'expires_at' => now()->subHour()]);
        Reservation::factory()->for($schedule, 'schedule')->create(['quantity' => 1]);
        Reservation::factory()->for($schedule, 'schedule')->expired()->create(['quantity' => 1]);

        $this->assertOffered([$schedule->slug]);
        $this->postJson(route('event-help'), ['message' => 'ada acara yang sedang buka?'])->assertJsonPath('choices.0.available', 1);
        Reservation::factory()->for($schedule, 'schedule')->create(['quantity' => 1]);
        $this->assertOffered([]);
        $this->travel(31)->minutes();
        $this->assertOffered([$schedule->slug]);
        $this->postJson(route('event-help'), ['message' => 'ada acara yang sedang buka?'])->assertJsonPath('choices.0.available', 2);
        Http::assertNothingSent();
    }

    public function test_offering_filters_apply_before_home_limit_catalog_count_pagination_and_search(): void
    {
        $this->clock();
        config(['event_help.api_key' => null]);
        Http::preventStrayRequests();
        EventSchedule::factory()->closed()->count(13)->create(['date' => '2026-11-09', 'title' => 'Gala Ditutup']);
        $schedules = EventSchedule::factory()->published()->count(13)->create(['date' => '2026-11-14', 'title' => 'Gala Terbuka']);

        $this->assertOffered($schedules->pluck('slug')->all());
        $this->get('/acara?page=2')->assertOk()->assertViewHas('events', fn ($events): bool => $events->total() === 13 && $events->count() === 1);
        $this->get('/acara?q=TERBUKA')->assertOk()->assertSee('13 acara ditemukan');
        $this->get('/acara?q=Ditutup')->assertOk()->assertSee('0 acara ditemukan')->assertSee('Acara belum ditemukan');
        Http::assertNothingSent();
    }

    public function test_specific_event_and_detail_context_do_not_turn_into_general_offerings(): void
    {
        $this->clock();
        config(['event_help.api_key' => null]);
        Http::preventStrayRequests();
        $gala = $this->schedule();
        $closed = $this->schedule(['title' => 'Workshop Batik', 'status' => 'closed', 'date' => '2026-10-01']);

        $this->postJson(route('event-help'), ['message' => 'Acara Workshop Batik masih buka?', 'context_slug' => $gala->slug])->assertOk()
            ->assertJsonPath('intent', 'registration')->assertJsonPath('events.0.slug', $closed->slug)->assertJsonPath('events.0.status', 'closed')
            ->assertJsonCount(0, 'choices');
        $this->postJson(route('event-help'), ['message' => 'harganya berapa?', 'context_slug' => $gala->slug])->assertOk()->assertJsonPath('events.0.price', 150000);
        $this->postJson(route('event-help'), ['message' => 'masih ada kuota?', 'context_slug' => $gala->slug])->assertOk()->assertJsonPath('events.0.available', 5);
        $this->postJson(route('event-help'), ['message' => 'Harga tiket acara yang tersedia?', 'context_slug' => $gala->slug])->assertOk()->assertJsonPath('intent', 'price')->assertJsonPath('events.0.slug', $gala->slug);
        Reservation::factory()->for($gala, 'schedule')->create(['quantity' => 5]);
        $this->postJson(route('event-help'), ['message' => 'Ada tiket Gala Budaya yang masih tersedia?'])->assertOk()
            ->assertJsonPath('intent', 'quota')->assertJsonPath('events.0.slug', $gala->slug)->assertJsonPath('events.0.available', 0)->assertJsonCount(0, 'choices');
        Http::assertNothingSent();
    }

    public function test_model_list_rechecks_offered_data_and_specific_model_selection_remains_specific(): void
    {
        $this->clock();
        config(['event_help.api_key' => 'synthetic-gemini-test-key-only']);
        Http::preventStrayRequests();
        $schedule = $this->schedule();
        Http::fake([GeminiEventClassifier::ENDPOINT => function () use ($schedule) {
            $schedule->update(['price' => 175000]);

            return Http::response(['status' => 'completed', 'steps' => [['type' => 'model_output', 'content' => [
                ['type' => 'text', 'text' => '{"intent":"list","event_query":"","event_refs":[]}'],
            ]]]]);
        }]);

        $this->postJson(route('event-help'), ['message' => 'Rekomendasikan kegiatan menyenangkan'])->assertOk()
            ->assertJsonPath('choices.0.price', 175000);
        $this->postJson(route('event-help'), ['message' => 'Ceritakan Gala Budaya'])->assertOk()
            ->assertJsonPath('intent', 'overview')->assertJsonPath('events.0.slug', $schedule->slug)->assertJsonCount(0, 'choices');
        Http::assertSentCount(2);
    }

    public function test_old_public_details_and_existing_reservation_lookup_stay_accessible(): void
    {
        $this->clock();
        config(['event_help.api_key' => null]);
        Http::preventStrayRequests();
        $closed = $this->schedule(['date' => '2026-10-01', 'status' => 'closed']);
        $past = $this->schedule(['date' => '2026-10-02']);
        $draft = $this->schedule(['status' => 'draft']);
        $reservation = Reservation::factory()->for($closed, 'schedule')->create(['status' => 'confirmed', 'paid_at' => now()->subMonth()]);
        ReservationTicket::factory()->for($reservation)->create(['holder_name' => 'Peserta Lama Demo', 'code' => 'GS-ABCDEF123456']);

        $this->assertOffered([]);
        $this->get(route('events.show', $closed->slug))->assertOk()->assertSee('Pendaftaran Ditutup');
        $this->get(route('events.show', $past->slug))->assertOk();
        $this->get(route('events.show', $draft->slug))->assertNotFound();
        $this->post(route('reservations.lookup.store'), ['code' => $reservation->code, 'email' => $reservation->buyer_email])
            ->assertOk()->assertSee('Peserta Lama Demo')->assertSee('GS-ABCDEF123456');
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.schedules.show', $closed))->assertOk();
        Http::assertNothingSent();
    }
}
