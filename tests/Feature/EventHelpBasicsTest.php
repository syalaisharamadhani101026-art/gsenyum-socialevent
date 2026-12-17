<?php

namespace Tests\Feature;

use App\Models\EventSchedule;
use App\Models\Reservation;
use App\Support\GeminiEventClassifier;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventHelpBasicsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public static function basicQuestions(): array
    {
        $cases = [];
        foreach (['active', 'missing', 'unavailable', 'timeout'] as $mode) {
            foreach (['ada acara apa aja ya?' => 'list', 'event apa yang tersedia?' => 'list',
                'caranya daftar gimana?' => 'reservation', 'gimana cara pesan tiket?' => 'reservation'] as $message => $intent) {
                $cases[$mode.' '.$message] = [$mode, $message, $intent];
            }
        }

        return $cases;
    }

    #[DataProvider('basicQuestions')]
    public function test_basic_indonesian_questions_use_local_answers_before_gemini(string $mode, string $message, string $intent): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-08 10:00:00', 'Asia/Jakarta'));
        config(['event_help.api_key' => $mode === 'missing' ? null : 'unit-test-gemini-secret-for-tests']);
        Http::preventStrayRequests();
        Http::fake([GeminiEventClassifier::ENDPOINT => $mode === 'timeout'
            ? fn () => throw new ConnectionException('cURL error 28: secret must not be returned')
            : Http::response(['status' => 'completed', 'steps' => [['type' => 'model_output', 'content' => [['type' => 'text',
                'text' => '{"intent":"list","event_query":"","event_refs":[]}']]]]], $mode === 'unavailable' ? 503 : 200)]);
        $first = EventSchedule::factory()->published()->create(['title' => 'Gala Budaya', 'date' => '2026-11-23']);
        $closed = EventSchedule::factory()->create(['title' => 'Workshop Batik', 'date' => '2026-12-01', 'status' => 'closed']);
        EventSchedule::factory()->create(['title' => 'DRAF RAHASIA']);

        $response = $this->postJson(route('event-help'), ['message' => $message])->assertOk()
            ->assertJsonPath('intent', $intent)->assertJsonPath('fallback', false)->assertJsonPath('notice', null)
            ->assertDontSee('DRAF RAHASIA')->assertDontSee('belum memahami')->assertDontSee('otomatis sedang terbatas');

        if ($intent === 'list') {
            $response->assertJsonCount(1, 'choices')->assertJsonPath('choices.0.title', 'Gala Budaya')
                ->assertJsonPath('choices.0.date_label', '23 November 2026')->assertJsonPath('choices.0.status_label', 'Tayang')
                ->assertJsonPath('choices.0.url', route('events.show', $first->slug))->assertDontSee($closed->slug);
            $this->postJson(route('event-help'), ['message' => $response->json('follow_up'), 'selected_slug' => $closed->slug])
                ->assertOk()->assertJsonPath('events.0.slug', $closed->slug)->assertJsonPath('events.0.status', 'closed');
        } else {
            $response->assertSee('jumlah tiket')->assertSee('satu nama pemegang')->assertSee('ringkasan')
                ->assertJsonFragment(['url' => route('events.index')])->assertJsonFragment(['url' => route('reservations.lookup')]);
        }
        Http::assertNothingSent();
    }

    public function test_empty_public_catalog_is_clear_and_registration_help_still_works(): void
    {
        config(['event_help.api_key' => null]);
        Http::preventStrayRequests();
        EventSchedule::factory()->create(['title' => 'DRAF RAHASIA']);

        $this->postJson(route('event-help'), ['message' => 'ada acara apa aja ya?'])->assertOk()
            ->assertJsonPath('intent', 'list')->assertJsonCount(0, 'choices')->assertJsonPath('notice', null)
            ->assertSee('Saat ini belum ada acara yang bisa dipesan bulan ini.')->assertDontSee('DRAF RAHASIA');
        $this->postJson(route('event-help'), ['message' => 'caranya daftar gimana?'])->assertOk()
            ->assertJsonPath('intent', 'reservation')->assertSee('satu nama pemegang')->assertJsonPath('notice', null);
        Http::assertNothingSent();
    }

    public function test_detail_price_and_quota_are_fresh_without_provider_even_when_unavailable(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-08 10:00:00', 'Asia/Jakarta'));
        config(['event_help.api_key' => 'unit-test-gemini-secret-for-tests']);
        Http::preventStrayRequests();
        Http::fake([GeminiEventClassifier::ENDPOINT => Http::response([], 503)]);
        $schedule = EventSchedule::factory()->published()->create(['price' => 350000, 'capacity' => 5]);

        $this->postJson(route('event-help'), ['message' => 'harganya berapa?', 'context_slug' => $schedule->slug])
            ->assertOk()->assertJsonPath('events.0.price', 350000)->assertJsonPath('notice', null);
        $schedule->update(['price' => 400000, 'capacity' => 6]);
        Reservation::factory()->for($schedule, 'schedule')->create(['quantity' => 2]);
        $this->postJson(route('event-help'), ['message' => 'masih ada kuota?', 'context_slug' => $schedule->slug])
            ->assertOk()->assertJsonPath('events.0.available', 4)->assertJsonPath('events.0.price', 400000)->assertJsonPath('notice', null);
        Http::assertNothingSent();
    }

    public function test_list_is_bounded_and_links_to_catalog_for_other_public_schedules(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-08 10:00:00', 'Asia/Jakarta'));
        config(['event_help.api_key' => null]);
        Http::preventStrayRequests();
        EventSchedule::factory()->published()->count(7)->create();

        $this->postJson(route('event-help'), ['message' => 'ada acara apa aja ya?'])->assertOk()
            ->assertJsonCount(6, 'choices')->assertSee('katalog')->assertJsonFragment(['url' => route('events.index')]);
        Http::assertNothingSent();
    }

    public function test_greetings_small_talk_hotel_contacts_and_natural_list_phrases_work_without_gemini(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-08 10:00:00', 'Asia/Jakarta'));
        config(['event_help.api_key' => null]);
        Http::preventStrayRequests();
        EventSchedule::factory()->published()->create(['title' => 'Gala Budaya', 'date' => '2026-11-23']);

        foreach (['hallo', 'haloo kak!', 'permisi min', 'selamat pagi', 'bisa bantu apa?', 'tes'] as $greeting) {
            $this->postJson(route('event-help'), ['message' => $greeting])->assertOk()
                ->assertJsonPath('intent', 'overview')->assertJsonPath('fallback', false)
                ->assertDontSee('belum memahami');
        }

        $this->postJson(route('event-help'), ['message' => 'makasih infonya kak'])->assertOk()
            ->assertJsonPath('intent', 'overview');

        foreach (['hallo, ada acara apa?', 'daftar acara', 'social event apa aja?'] as $listQuery) {
            $this->postJson(route('event-help'), ['message' => $listQuery])->assertOk()
                ->assertJsonPath('intent', 'list')->assertJsonPath('choices.0.title', 'Gala Budaya');
        }

        Http::assertNothingSent();
    }

    public function test_hotel_contacts_payment_and_banquet_help_work_without_gemini(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-08 10:00:00', 'Asia/Jakarta'));
        config(['event_help.api_key' => null]);
        Http::preventStrayRequests();

        foreach (['nomor whatsapp cs?', 'email hotel apa?', 'alamat grand senyum', 'kalo saya mauj hub adminnya kemana ya', 'hubungi cs lewat mana?'] as $hotelQuery) {
            $this->postJson(route('event-help'), ['message' => $hotelQuery])->assertOk()
                ->assertJsonPath('intent', 'overview')->assertSee('Diponegoro')->assertSee('0821-3547-7676');
        }

        $this->postJson(route('event-help'), ['message' => 'bisa bayar pakai qris?'])->assertOk()
            ->assertJsonPath('intent', 'reservation')->assertSee('Midtrans');

        $this->postJson(route('event-help'), ['message' => 'ada paket apa?'])->assertOk()
            ->assertJsonPath('intent', 'banquet')->assertSee('Wedding');

        Http::assertNothingSent();
    }

    public function test_gemini_conversational_reply_is_used_safely_without_fabricated_urls_or_prices(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-08 10:00:00', 'Asia/Jakarta'));
        config(['event_help.api_key' => 'unit-test-gemini-secret-for-tests', 'event_help.model' => 'gemini-test']);
        Http::preventStrayRequests();
        EventSchedule::factory()->published()->create(['title' => 'Gala Budaya', 'date' => '2026-11-23']);

        Http::fake([GeminiEventClassifier::ENDPOINT => Http::sequence()
            ->push(['status' => 'completed', 'steps' => [['type' => 'model_output', 'content' => [['type' => 'text',
                'text' => '{"intent":"overview","event_query":"","event_refs":[],"reply":"Tentu! Acara di Grand Senyum terbuka untuk tamu hotel maupun umum dengan suasana hangat."}']]]]])
            ->push(['status' => 'completed', 'steps' => [['type' => 'model_output', 'content' => [['type' => 'text',
                'text' => '{"intent":"overview","event_query":"","event_refs":[],"reply":"Cek https://evil.test harga Rp 100"}']]]]])]);

        $this->postJson(route('event-help'), ['message' => 'apakah tamu dari luar hotel boleh ikut?'])->assertOk()
            ->assertJsonPath('intent', 'overview')
            ->assertSee('terbuka untuk tamu hotel maupun umum');

        $this->postJson(route('event-help'), ['message' => 'boleh ajak teman?'])->assertOk()
            ->assertJsonPath('intent', 'overview')
            ->assertDontSee('evil.test');
    }
}
