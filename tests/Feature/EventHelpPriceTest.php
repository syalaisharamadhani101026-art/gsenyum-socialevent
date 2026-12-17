<?php

namespace Tests\Feature;

use App\Models\EventSchedule;
use App\Models\Reservation;
use App\Support\GeminiEventClassifier;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventHelpPriceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function fixture(): EventSchedule
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-08 10:00:00', 'Asia/Jakarta'));
        EventSchedule::factory()->closed()->count(3)->sequence(
            ['title' => 'Public Speaking Workshop', 'date' => '2026-10-01'],
            ['title' => 'Coffee Brewing Class', 'date' => '2026-10-03'],
            ['title' => 'Creative Flower Arrangement', 'date' => '2026-10-08'],
        )->create();

        return EventSchedule::factory()->published()->create(['title' => 'Gala Budaya', 'price' => 100000,
            'date' => '2026-11-14', 'start_time' => '18:00', 'capacity' => 30]);
    }

    public static function localPriceQuestions(): array
    {
        $cases = [];
        foreach (['harganya berapa?', 'berapa harga tiketnya?', 'Harga'] as $message) {
            foreach (['home', 'catalog', 'detail'] as $page) {
                foreach (['missing', 'http_error'] as $mode) {
                    $cases[$message.' '.$page.' '.$mode] = [$message, $page, $mode];
                }
            }
        }

        return $cases;
    }

    #[DataProvider('localPriceQuestions')]
    public function test_local_price_quotes_gala_from_page_context_or_single_offering_without_gemini(string $message, string $page, string $mode): void
    {
        $gala = $this->fixture();
        config(['event_help.api_key' => $mode === 'missing' ? null : 'synthetic-test-key-only-for-price']);
        Http::preventStrayRequests();
        Http::fake([GeminiEventClassifier::ENDPOINT => Http::response([], 503)]);
        $url = match ($page) {
            'home' => route('home'), 'catalog' => route('events.index'), 'detail' => route('events.show', $gala->slug),
        };
        $pageSlug = $page === 'detail' ? $gala->slug : null;
        $this->get($url)->assertOk()->assertSee('data-context-slug="'.($pageSlug ?? '').'"', false);

        $this->postJson(route('event-help'), ['message' => $message, 'context_slug' => $pageSlug,
            'page_context_slug' => $pageSlug, 'selected_slug' => null])->assertOk()
            ->assertJsonPath('intent', 'price')->assertJsonPath('context_slug', $gala->slug)
            ->assertJsonPath('events.0.price', 100000)->assertJsonPath('events.0.price_label', 'Rp 100.000 per tiket')
            ->assertJsonPath('events.0.title', 'Gala Budaya')->assertJsonCount(0, 'choices')
            ->assertJsonPath('fallback', false)->assertJsonPath('notice', null)
            ->assertSee('Harga tiket Gala Budaya')->assertSee('Rp 100.000 per tiket')
            ->assertDontSee('Public Speaking Workshop')->assertDontSee('Coffee Brewing Class')->assertDontSee('Creative Flower Arrangement');
        Http::assertNothingSent();
    }

    public function test_generic_price_with_multiple_offerings_clarifies_only_bookable_schedules_and_selection_uses_latest_price(): void
    {
        $gala = $this->fixture();
        config(['event_help.api_key' => null]);
        Http::preventStrayRequests();
        $second = EventSchedule::factory()->published()->create(['title' => 'Workshop Batik', 'date' => '2026-11-20', 'price' => 200000]);
        EventSchedule::factory()->published()->create(['date' => '2026-12-01', 'title' => 'Bulan depan']);
        EventSchedule::factory()->closed()->create(['date' => '2026-11-21', 'title' => 'Sudah ditutup']);
        $full = EventSchedule::factory()->published()->create(['date' => '2026-11-18', 'title' => 'Kuota habis', 'capacity' => 1]);
        Reservation::factory()->for($full, 'schedule')->create(['quantity' => 1]);

        $response = $this->postJson(route('event-help'), ['message' => 'harganya berapa?', 'context_slug' => null, 'page_context_slug' => null])
            ->assertOk()->assertJsonPath('message', 'Harga tiket acara yang mana? Pilih nama dan tanggal pelaksanaan berikut.')
            ->assertJsonPath('intent', 'price')->assertJsonCount(2, 'choices')->assertJsonCount(0, 'events')
            ->assertDontSee('Public Speaking Workshop')->assertDontSee('Bulan depan')->assertDontSee('Sudah ditutup')->assertDontSee('Kuota habis');
        $this->assertSame([$gala->slug, $second->slug], array_column($response->json('choices'), 'slug'));
        $second->update(['price' => 225000]);
        $this->postJson(route('event-help'), ['message' => 'Harga', 'selected_slug' => $second->slug, 'page_context_slug' => null])
            ->assertOk()->assertJsonPath('events.0.slug', $second->slug)->assertJsonPath('events.0.price', 225000)->assertJsonCount(0, 'choices');
        Http::assertNothingSent();
    }

    public function test_generic_price_does_not_fall_back_to_historical_public_schedules_when_offerings_are_empty(): void
    {
        $gala = $this->fixture();
        $gala->forceFill(['status' => 'closed'])->save();
        config(['event_help.api_key' => null]);
        Http::preventStrayRequests();

        $this->postJson(route('event-help'), ['message' => 'harganya berapa?', 'page_context_slug' => null])->assertOk()
            ->assertJsonPath('intent', 'price')->assertJsonPath('message', 'Saat ini belum ada acara yang bisa dipesan bulan ini.')
            ->assertJsonCount(0, 'events')->assertJsonCount(0, 'choices')->assertJsonPath('fallback', false)->assertJsonPath('notice', null)
            ->assertDontSee('Public Speaking Workshop');
        Http::assertNothingSent();
    }

    public function test_detail_context_survives_a_general_list_reply_and_overrides_unrelated_conversation_for_generic_price(): void
    {
        $gala = $this->fixture();
        config(['event_help.api_key' => null]);
        Http::preventStrayRequests();
        $old = EventSchedule::where('title', 'Public Speaking Workshop')->firstOrFail();
        $this->postJson(route('event-help'), ['message' => 'ada acara yang sedang buka?', 'context_slug' => $gala->slug, 'page_context_slug' => $gala->slug])
            ->assertOk()->assertJsonPath('context_slug', null);
        $this->postJson(route('event-help'), ['message' => 'harganya berapa?', 'context_slug' => null, 'page_context_slug' => $gala->slug])
            ->assertOk()->assertJsonPath('events.0.slug', $gala->slug)->assertJsonPath('events.0.price', 100000);
        $this->postJson(route('event-help'), ['message' => 'Harga', 'context_slug' => $old->slug, 'page_context_slug' => $gala->slug])
            ->assertOk()->assertJsonPath('events.0.slug', $gala->slug);
        Http::assertNothingSent();
    }

    public function test_catalog_price_uses_offerings_instead_of_conversation_from_a_previous_historical_answer(): void
    {
        $gala = $this->fixture();
        config(['event_help.api_key' => null]);
        Http::preventStrayRequests();
        $old = EventSchedule::where('title', 'Public Speaking Workshop')->firstOrFail();

        $this->postJson(route('event-help'), ['message' => 'Harga', 'context_slug' => $old->slug, 'page_context_slug' => null])
            ->assertOk()->assertJsonPath('events.0.slug', $gala->slug)->assertJsonPath('events.0.price', 100000);
        Http::assertNothingSent();
    }

    public function test_explicit_other_event_overrides_detail_and_closed_event_quotes_price_without_booking(): void
    {
        $gala = $this->fixture();
        config(['event_help.api_key' => null]);
        Http::preventStrayRequests();
        $other = EventSchedule::factory()->closed()->create(['title' => 'Workshop Membatik', 'date' => '2026-11-15', 'price' => 225000]);

        $this->postJson(route('event-help'), ['message' => 'berapa harga tiket Workshop Membatik?', 'context_slug' => $gala->slug,
            'page_context_slug' => $gala->slug])->assertOk()->assertJsonPath('events.0.slug', $other->slug)
            ->assertJsonPath('events.0.price', 225000)->assertJsonPath('events.0.reservation_url', null)
            ->assertSee('Pendaftaran Ditutup')->assertJsonCount(0, 'choices');
        $this->postJson(route('event-help'), ['message' => 'harganya berapa?', 'page_context_slug' => $other->slug])
            ->assertOk()->assertJsonPath('events.0.slug', $other->slug)->assertJsonPath('events.0.reservation_url', null)->assertSee('Pendaftaran Ditutup');
        Http::assertNothingSent();
    }

    public function test_explicit_ambiguous_title_prefers_relevant_offerings_and_can_be_resolved_by_date(): void
    {
        $this->fixture();
        config(['event_help.api_key' => null]);
        Http::preventStrayRequests();
        EventSchedule::factory()->closed()->create(['title' => 'Workshop Membatik', 'date' => '2026-10-01']);
        $first = EventSchedule::factory()->published()->create(['title' => 'Workshop Membatik', 'date' => '2026-11-15']);
        $second = EventSchedule::factory()->published()->create(['title' => 'Workshop Membatik', 'date' => '2026-11-22', 'price' => 250000]);

        $response = $this->postJson(route('event-help'), ['message' => 'Harga Workshop Membatik', 'page_context_slug' => null])->assertOk()
            ->assertJsonCount(2, 'choices')->assertJsonCount(0, 'events')->assertDontSee('1 Oktober 2026');
        $this->assertSame([$first->slug, $second->slug], array_column($response->json('choices'), 'slug'));
        $this->postJson(route('event-help'), ['message' => 'Harga Workshop Membatik 2026-11-22', 'page_context_slug' => null])
            ->assertOk()->assertJsonPath('events.0.slug', $second->slug)->assertJsonPath('events.0.price', 250000);
        Http::assertNothingSent();
    }

    public function test_page_context_is_validated_and_draft_context_never_leaks_price(): void
    {
        $this->fixture();
        config(['event_help.api_key' => null]);
        Http::preventStrayRequests();
        $draft = EventSchedule::factory()->create(['title' => 'DRAF RAHASIA', 'price' => 999999]);

        $this->postJson(route('event-help'), ['message' => 'Harga', 'page_context_slug' => [$draft->slug]])
            ->assertUnprocessable()->assertJsonValidationErrors('page_context_slug');
        $this->postJson(route('event-help'), ['message' => 'Harga', 'page_context_slug' => $draft->slug])
            ->assertOk()->assertJsonCount(0, 'events')->assertJsonCount(0, 'choices')->assertDontSee('DRAF RAHASIA')->assertDontSee('999999');
        Http::assertNothingSent();
    }
}
