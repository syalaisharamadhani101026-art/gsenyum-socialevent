<?php

namespace Tests\Feature;

use App\Models\EventSchedule;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ReservationQuantityInputTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function document(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);

        return new DOMXPath($document);
    }

    public function test_customer_starts_at_zero_with_manual_input_and_no_holder_fields(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 10:00:00', 'Asia/Jakarta'));
        $schedule = EventSchedule::factory()->published()->create(['capacity' => 7]);
        $response = $this->get(route('reservations.create', $schedule->slug))->assertOk()->assertViewHas('quantity', 0);
        $document = $this->document($response->getContent());

        $this->assertCount(1, $document->query('//form[@data-ticket-picker]//input[@name="quantity"][@type="number"][@value="0"][@min="0"][@step="1"]'));
        $this->assertCount(0, $document->query('//form[@data-ticket-picker]//select'));
        $this->assertCount(0, $document->query('//div[@data-holder-fields]//input'));
        $this->assertCount(1, $document->query('//input[@data-ticket-quantity][@value="0"]'));
        $this->assertSame('7', $document->evaluate('string(//form[@data-ticket-picker]/@data-available)'));
        $this->assertSame('20', $document->evaluate('string(//form[@data-ticket-picker]/@data-max-tickets)'));
        $this->assertCount(1, $document->query('//dialog[@id="ticket-quantity-notice"]//button[@type="button"]'));
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_manual_quantity_renders_matching_names_and_zero_clears_them_without_creating_orders(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 10:00:00', 'Asia/Jakarta'));
        $schedule = EventSchedule::factory()->published()->create();
        $url = route('reservations.create', $schedule->slug);
        $response = $this->get($url.'?quantity=3')->assertOk()->assertViewHas('quantity', 3);
        $token = $response->viewData('token');
        $this->assertCount(3, $this->document($response->getContent())->query('//div[@data-holder-fields]//input'));
        $response = $this->get($url.'?form='.$token.'&quantity=0')->assertOk()->assertViewHas('quantity', 0);
        $this->assertCount(0, $this->document($response->getContent())->query('//div[@data-holder-fields]//input'));
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_current_capacity_includes_active_holds_and_excess_quantity_returns_popup_message(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 10:00:00', 'Asia/Jakarta'));
        $schedule = EventSchedule::factory()->published()->create(['capacity' => 5]);
        Reservation::factory()->for($schedule, 'schedule')->create(['quantity' => 4]);
        $response = $this->get(route('reservations.create', $schedule->slug, absolute: false).'?quantity=2')->assertOk();
        $document = $this->document($response->getContent());
        $this->assertSame('1', $document->evaluate('string(//form[@data-ticket-picker]/@data-available)'));
        $this->assertSame('Kapasitas tidak mencukupi. Tersedia 1 tiket. Silakan kurangi jumlah tiket.',
            $document->evaluate('string(//dialog[@id="ticket-quantity-notice"]/@data-message)'));
        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_zero_cannot_advance_to_summary_even_when_client_checks_are_bypassed(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 10:00:00', 'Asia/Jakarta'));
        $schedule = EventSchedule::factory()->published()->create();
        $url = route('reservations.create', $schedule->slug);
        $token = $this->get($url)->viewData('token');

        $this->from($url)->post(route('reservations.preview', $schedule->slug), [
            'form_token' => $token, 'quantity' => 0, 'holders' => [], 'buyer_name' => 'Pembeli',
            'buyer_email' => 'buyer@example.test', 'buyer_whatsapp' => '081234567890',
        ])->assertRedirect($url)->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_server_rechecks_capacity_and_preserves_names_when_seats_change_after_loading_form(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 10:00:00', 'Asia/Jakarta'));
        $schedule = EventSchedule::factory()->published()->create(['capacity' => 3]);
        $url = route('reservations.create', $schedule->slug);
        $token = $this->get($url.'?quantity=3')->viewData('token');
        Reservation::factory()->for($schedule, 'schedule')->create(['quantity' => 1]);

        $this->from($url)->post(route('reservations.preview', $schedule->slug), [
            'form_token' => $token, 'quantity' => 3, 'holders' => ['Ayu', 'Bima', 'Citra'],
            'buyer_name' => 'Pembeli', 'buyer_email' => 'buyer@example.test', 'buyer_whatsapp' => '081234567890',
        ])->assertRedirect($url);
        $response = $this->get($url)->assertOk()->assertSee('Ayu')->assertSee('Bima')->assertSee('Citra');
        $this->assertSame('Kapasitas tidak mencukupi. Tersedia 2 tiket. Silakan kurangi jumlah tiket.',
            $this->document($response->getContent())->evaluate('string(//dialog[@id="ticket-quantity-notice"]/@data-message)'));
        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_editing_a_valid_summary_preserves_quantity_and_buyer_data(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-09 10:00:00', 'Asia/Jakarta'));
        $schedule = EventSchedule::factory()->published()->create();
        $url = route('reservations.create', $schedule->slug);
        $token = $this->get($url)->viewData('token');
        $this->post(route('reservations.preview', $schedule->slug), [
            'form_token' => $token, 'quantity' => 2, 'holders' => ['Ayu', 'Bima'],
            'buyer_name' => 'Pembeli', 'buyer_email' => 'buyer@example.test', 'buyer_whatsapp' => '081234567890',
        ])->assertRedirectToRoute('reservations.summary', $token);

        $response = $this->get($url.'?form='.$token)->assertOk()->assertViewHas('quantity', 2)->assertSee('Ayu')->assertSee('Bima');
        $document = $this->document($response->getContent());
        $this->assertSame('buyer@example.test', $document->evaluate('string(//input[@name="buyer_email"]/@value)'));
        $this->assertSame('2', $document->evaluate('string(//input[@id="ticket-quantity"]/@value)'));
    }
}
