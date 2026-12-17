<?php

namespace Tests\Feature;

use App\Models\EventSchedule;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomerFlowPolishTest extends TestCase
{
    use LazilyRefreshDatabase;

    public static function offeredCounts(): array
    {
        return ['empty' => [0], 'one' => [1], 'four' => [4], 'five' => [5]];
    }

    #[DataProvider('offeredCounts')]
    public function test_home_renders_at_most_four_nearest_eligible_cards_without_changing_catalog(int $count): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 10:00:00', 'Asia/Jakarta'));
        $states = [
            ['date' => '2026-11-20', 'start_time' => '18:00'], ['date' => '2026-11-12', 'start_time' => '20:00'],
            ['date' => '2026-11-18', 'start_time' => '18:00'], ['date' => '2026-11-12', 'start_time' => '17:00'],
            ['date' => '2026-11-14', 'start_time' => '18:00'],
        ];
        $schedules = collect();
        foreach (array_slice($states, 0, $count) as $index => $state) {
            $schedules->push(EventSchedule::factory()->published()->create([...$state, 'price' => 125000,
                'title' => 'Gala Budaya — Perayaan Seni dan Kebersamaan Grand Senyum Yogyakarta '.$index]));
        }
        EventSchedule::factory()->published()->create(['date' => '2026-10-31', 'title' => 'Acara lama']);
        EventSchedule::factory()->closed()->create(['date' => '2026-11-10', 'title' => 'Acara ditutup']);
        EventSchedule::factory()->create(['date' => '2026-11-10', 'title' => 'Acara draf']);
        EventSchedule::factory()->published()->create(['date' => '2026-12-01', 'title' => 'Acara bulan depan']);
        $full = EventSchedule::factory()->published()->create(['date' => '2026-11-10', 'title' => 'Acara penuh', 'capacity' => 2]);
        Reservation::factory()->for($full, 'schedule')->create(['quantity' => 2]);
        $indices = match ($count) {
            0 => [], 1 => [0], 4 => [3, 1, 2, 0], 5 => [3, 1, 4, 2],
        };
        $expected = collect($indices)->map(fn (int $index): EventSchedule => $schedules[$index]);

        $response = $this->get('/')->assertOk()->assertViewHas('events', fn ($events): bool => $events->pluck('slug')->all() === $expected->pluck('slug')->all());

        $document = $this->document($response->getContent());
        $cards = $document->query('//section[@id="pengalaman"]//article[contains(@class,"event-card")]');
        $this->assertCount(min(4, $count), $cards);
        foreach ($cards as $index => $card) {
            $this->assertSame($expected[$index]->title, $document->evaluate('string(.//h3/a)', $card));
            $this->assertSame(route('events.show', $expected[$index]->slug), $document->evaluate('string(.//h3/a/@href)', $card));
            $this->assertSame('Rp125.000', $document->evaluate('string(.//div[contains(@class,"event-card-bottom")]/p/strong)', $card));
        }
        if ($count === 0) {
            $response->assertSee('Belum ada acara yang bisa dipesan bulan ini.');
        } else {
            $this->assertCount(1, $document->query('//div[contains(@class,"home-event-grid")]'));
        }
        $this->get('/acara')->assertOk()->assertDontSee('home-event-grid')->assertViewHas('events', fn ($events): bool => $events->total() === $count);
    }

    public function test_new_reservation_exposes_only_its_exact_copy_code_and_that_code_opens_lookup(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 10:00:00', 'Asia/Jakarta'));
        $schedule = EventSchedule::factory()->published()->create();
        $token = $this->get(route('reservations.create', $schedule->slug))->assertOk()->viewData('token');
        $this->post(route('reservations.preview', $schedule->slug), ['form_token' => $token, 'quantity' => 3,
            'buyer_name' => 'Budi', 'buyer_email' => 'budi@example.test', 'buyer_whatsapp' => '081234567890',
            'holders' => ['Budi', 'Anita', 'Citra']])->assertRedirectToRoute('reservations.summary', $token);
        $this->post(route('reservations.store', $token), ['confirm' => 1, 'quote_token' => session('reservation_forms.'.$token.'.quote_token')])
            ->assertRedirectToRoute('reservations.result');

        $response = $this->get(route('reservations.result'))->assertOk()->assertSee('Menunggu Pembayaran');
        $document = $this->document($response->getContent());
        $buttons = $document->query('//button[@data-copy-code]');
        $this->assertCount(1, $buttons);
        $code = $buttons[0]->getAttribute('data-copy-code');
        $reservation = Reservation::sole();
        $this->assertSame($reservation->code, $code);
        $this->assertSame(trim($code), $code);
        $this->assertSame('button', $buttons[0]->getAttribute('type'));
        $this->assertSame('Salin kode reservasi', $buttons[0]->getAttribute('aria-label'));
        $this->assertSame($code, $document->evaluate('string(//h2//code[@data-copy-value])'));

        $this->post(route('reservations.lookup.store'), ['code' => $code, 'email' => 'budi@example.test'])
            ->assertOk()->assertViewHas('reservation', fn (Reservation $result): bool => $result->id === $reservation->id)
            ->assertSee('Anita')->assertSee('Citra')->assertDontSee('Kode disalin');
        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_each_issued_ticket_copy_button_matches_its_holder_on_lookup_and_result(): void
    {
        $reservation = Reservation::factory()->create(['status' => 'confirmed', 'quantity' => 3]);
        ReservationTicket::factory()->for($reservation)->count(3)->sequence(
            ['position' => 1, 'holder_name' => 'Budi', 'code' => 'GS-A1B2C3D4E5F6'],
            ['position' => 2, 'holder_name' => 'Anita', 'code' => 'GS-123456ABCDEF'],
            ['position' => 3, 'holder_name' => 'Citra', 'code' => 'GS-987654FEDCBA']
        )->create();

        $lookup = $this->post(route('reservations.lookup.store'), ['code' => $reservation->code, 'email' => $reservation->buyer_email])
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private');

        foreach ([$lookup, $this->get(route('reservations.result'))->assertOk()] as $response) {
            $document = $this->document($response->getContent());
            $this->assertCount(4, $document->query('//button[@data-copy-code]'));
            $rows = $document->query('//ol[@class="holder-list"]/li');
            foreach ($reservation->tickets as $index => $ticket) {
                $this->assertSame($ticket->holder_name, $document->evaluate('string(.//strong)', $rows[$index]));
                $this->assertSame($ticket->code, $document->evaluate('string(.//button/@data-copy-code)', $rows[$index]));
                $this->assertSame($ticket->code, $document->evaluate('string(.//code[@data-copy-value])', $rows[$index]));
                $this->assertSame('Salin kode tiket '.$ticket->holder_name, $document->evaluate('string(.//button/@aria-label)', $rows[$index]));
                $this->assertSame('button', $document->evaluate('string(.//button/@type)', $rows[$index]));
                $this->assertSame('', $document->evaluate('string(.//span[@data-copy-feedback])', $rows[$index]));
            }
        }
    }

    public static function invalidLookups(): array
    {
        return ['empty code' => [['code' => '', 'email' => 'budi@example.test'], 'code', 'Kode reservasi atau kode tiket wajib diisi.'],
            'invalid email' => [['code' => 'GS-2611-0123456789ABCDEF', 'email' => 'bukan-email'], 'email', 'Masukkan alamat email yang valid.']];
    }

    #[DataProvider('invalidLookups')]
    public function test_lookup_errors_remain_readable_and_submit_has_its_own_action_row(array $input, string $field, string $message): void
    {
        $this->get('/cek-reservasi')->assertOk();
        $this->from('/cek-reservasi')->post('/cek-reservasi', $input)
            ->assertRedirect('/cek-reservasi')->assertSessionHasErrors([$field => $message]);

        $response = $this->withCookie(config('session.cookie'), session()->getId())->get('/cek-reservasi')->assertOk()->assertSee($message);
        $document = $this->document($response->getContent());
        $this->assertCount(1, $document->query('//form[contains(@class,"reservation-lookup-form")]/div[contains(@class,"lookup-actions")]/button[@type="submit"]'));
        $this->assertCount(2, $document->query('//form[contains(@class,"reservation-lookup-form")]/div[@class="form-grid"]/div/input'));
        $this->assertCount(1, $document->query('//input[@name="'.$field.'"][@aria-invalid="true"]'));
        $this->assertSame($input[$field], $document->evaluate('string(//input[@name="'.$field.'"]/@value)'));
    }

    public function test_mismatched_lookup_retains_inputs_and_never_discloses_codes_or_holder_details(): void
    {
        $reservation = Reservation::factory()->create();
        ReservationTicket::factory()->for($reservation)->create(['holder_name' => 'Nama Rahasia', 'code' => 'GS-ABCDEF123456']);

        $response = $this->post(route('reservations.lookup.store'), ['code' => $reservation->code, 'email' => 'wrong@example.test'])
            ->assertUnprocessable()->assertSee('Data reservasi tidak ditemukan. Periksa kode dan email Anda.')
            ->assertDontSee('Nama Rahasia')->assertDontSee('GS-ABCDEF123456')->assertDontSee('data-copy-code')
            ->assertSee('Cari Reservasi');

        $document = $this->document($response->getContent());
        $this->assertSame($reservation->code, $document->evaluate('string(//input[@name="code"]/@value)'));
        $this->assertSame('wrong@example.test', $document->evaluate('string(//input[@name="email"]/@value)'));
        $this->get(route('reservations.result'))->assertRedirectToRoute('reservations.lookup');
    }

    public function test_copy_control_is_safe_inside_a_form_and_escapes_labels(): void
    {
        $html = (string) $this->blade('<form><x-copy-code :code="$code" :label="$label"/></form>',
            ['code' => 'GS-2611-0123456789ABCDEF', 'label' => 'Salin kode tiket <script>alert(1)</script>']);
        $document = $this->document($html);

        $this->assertCount(1, $document->query('//form//button[@type="button"]'));
        $this->assertCount(0, $document->query('//script'));
        $this->assertSame('GS-2611-0123456789ABCDEF', $document->evaluate('string(//button/@data-copy-code)'));
        $this->assertCount(1, $document->query('//code[@data-copy-value][@tabindex="0"]'));
        $this->assertCount(1, $document->query('//span[@data-copy-feedback][@role="status"][@aria-live="polite"]'));
    }

    private function document(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return new DOMXPath($document);
    }
}
