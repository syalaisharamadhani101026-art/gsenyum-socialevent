<?php

namespace Tests\Feature;

use App\Models\EventExpense;
use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaymentExpensePresentationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function document(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);

        return new DOMXPath($document);
    }

    public function test_payment_list_splits_identifiers_shows_only_a_badge_and_uses_small_icon_actions(): void
    {
        $this->freezeTime();
        $attempt = PaymentAttempt::factory()->create(['page_expires_at' => now()->subMinute(), 'problem' => 'not_found']);
        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.payments.index'))->assertOk()->assertDontSee('Pembayaran Midtrans');
        $document = $this->document($response->getContent());
        $this->assertCount(1, $document->query('//h1'));
        $this->assertSame('Pembayaran Ticket', $document->evaluate('string(//h1)'));
        $this->assertCount(4, $document->query('//form[@method="GET"]//div[@class="form-field"]'));
        $this->assertSame('Kode Reservasi', $document->evaluate('string(//table/thead/tr/th[1])'));
        $this->assertSame('Order ID Midtrans', $document->evaluate('string(//table/thead/tr/th[2])'));
        $this->assertSame($attempt->reservation->code, trim($document->evaluate('string(//table/tbody/tr/td[1])')));
        $this->assertSame($attempt->order_id, trim($document->evaluate('string(//table/tbody/tr/td[2])')));
        $this->assertSame(route('admin.reservations.show', $attempt->reservation), $document->evaluate('string(//table/tbody/tr/td[1]/a/@href)'));
        $this->assertSame('Belum Pasti', trim($document->evaluate('string(//table/tbody/tr/td[5])')));
        $this->assertCount(0, $document->query('//table/tbody/tr/td[5]/small'));
        foreach ($document->query('//table//button') as $button) {
            $this->assertSame('', trim($button->textContent));
            $this->assertNotSame('', $button->getAttribute('aria-label'));
            $this->assertNotSame('', $button->getAttribute('title'));
            $this->assertCount(1, $document->query('.//*[local-name()="svg"][@width="16"]', $button));
        }
        $this->assertCount(1, $document->query('//form[@data-confirm-title="Batalkan pembayaran?"]'));
        $this->assertCount(1, $document->query('//div[@class="table-scroll"][@tabindex="0"]//table[contains(@class,"schedule-management-table")]'));
    }

    public static function displayStates(): array
    {
        return [
            'pending' => [['status' => 'pending'], 'uncertain', 'Belum Pasti'],
            'method denied while Snap open' => [['status' => 'failed', 'provider_status' => 'deny'], 'uncertain', 'Belum Pasti'],
            'confirmed expired' => [['status' => 'expired', 'closed_at' => '2026-11-10 10:00:00'], 'failed', 'Gagal'],
            'confirmed cancelled' => [['status' => 'failed', 'closed_at' => '2026-11-10 10:00:00', 'provider_status' => 'cancel'], 'failed', 'Gagal'],
            'successful' => [['status' => 'success', 'paid_at' => '2026-11-10 10:00:00'], 'success', 'Berhasil'],
            'refunded' => [['status' => 'success', 'paid_at' => '2026-11-10 10:00:00', 'provider_status' => 'refund'], 'success', 'Berhasil'],
            'historic refund without paid date' => [['status' => 'unknown', 'provider_status' => 'partial_refund'], 'success', 'Berhasil'],
        ];
    }

    #[DataProvider('displayStates')]
    public function test_three_status_groups_match_labels_and_database_filters(array $state, string $filter, string $label): void
    {
        $attempt = PaymentAttempt::factory()->create($state);
        $this->actingAs(User::factory()->admin()->create());
        foreach (array_keys(PaymentAttempt::LIST_STATUSES) as $group) {
            $response = $this->get(route('admin.payments.index', ['status' => $group]))->assertOk();
            if ($group === $filter) {
                $response->assertSee($attempt->order_id)->assertViewHas('attempts', fn ($items): bool => $items->total() === 1);
                $this->assertSame($label, trim($this->document($response->getContent())->evaluate('string(//table/tbody/tr/td[5])')));
            } else {
                $response->assertDontSee($attempt->order_id)->assertViewHas('attempts', fn ($items): bool => $items->total() === 0);
            }
        }
    }

    public function test_schedule_wib_creation_dates_status_and_pagination_are_combined(): void
    {
        $schedule = EventSchedule::factory()->create();
        $reservation = Reservation::factory()->for($schedule, 'schedule')->create();
        PaymentAttempt::factory()->for($reservation)->count(17)->create(['created_at' => '2026-11-10 00:00:00']);
        PaymentAttempt::factory()->for($reservation)->create(['created_at' => '2026-11-10 23:59:59']);
        $before = PaymentAttempt::factory()->for($reservation)->create(['created_at' => '2026-11-09 23:59:59']);
        $after = PaymentAttempt::factory()->for($reservation)->create(['created_at' => '2026-11-11 00:00:00']);
        $paid = PaymentAttempt::factory()->for($reservation)->create(['created_at' => '2026-11-10 12:00:00', 'status' => 'success']);
        $other = PaymentAttempt::factory()->create(['created_at' => '2026-11-10 12:00:00']);
        $filters = ['schedule_id' => $schedule->id, 'from' => '2026-11-10', 'to' => '2026-11-10', 'status' => 'uncertain'];
        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.payments.index', $filters))->assertOk()
            ->assertViewHas('attempts', fn ($items): bool => $items->total() === 18 && $items->count() === 15);
        foreach ([$before, $after, $paid, $other] as $excluded) {
            $response->assertDontSee($excluded->order_id);
        }
        $next = $response->viewData('attempts')->nextPageUrl();
        parse_str(parse_url($next, PHP_URL_QUERY), $query);
        foreach ($filters as $key => $value) {
            $this->assertSame((string) $value, (string) $query[$key]);
        }
        $this->get($next)->assertOk()->assertViewHas('attempts', fn ($items): bool => $items->count() === 3);
        $this->getJson(route('admin.payments.index', ['from' => '2026-11-11', 'to' => '2026-11-10']))->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->getJson(route('admin.payments.index', ['schedule_id' => 999999]))->assertUnprocessable()->assertJsonValidationErrors('schedule_id');
    }

    public function test_wib_dates_are_translated_when_application_timestamp_storage_uses_utc(): void
    {
        config(['app.timezone' => 'UTC']);
        $inside = PaymentAttempt::factory()->create(['created_at' => '2026-11-09 17:00:00']);
        $before = PaymentAttempt::factory()->create(['created_at' => '2026-11-09 16:59:59']);
        $after = PaymentAttempt::factory()->create(['created_at' => '2026-11-10 17:00:00']);
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.payments.index', ['from' => '2026-11-10', 'to' => '2026-11-10']))->assertOk()
            ->assertSee($inside->order_id)->assertDontSee($before->order_id)->assertDontSee($after->order_id);
    }

    public function test_cancel_icon_is_only_visible_for_unpaid_eligible_attempts(): void
    {
        $this->freezeTime();
        $schedule = EventSchedule::factory()->published()->create(['date' => now('Asia/Jakarta')->addDay()->format('Y-m-d')]);
        $order = Reservation::factory()->for($schedule, 'schedule')->create();
        $expired = PaymentAttempt::factory()->for($order)->create(['page_expires_at' => now()->subMinute()]);
        $active = PaymentAttempt::factory()->for($order)->create();
        $closed = PaymentAttempt::factory()->for($order)->create(['closed_at' => now(), 'status' => 'expired']);
        $paid = PaymentAttempt::factory()->create(['status' => 'success', 'paid_at' => now()]);
        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.payments.index'))->assertOk();
        $document = $this->document($response->getContent());
        $this->assertCount(1, $document->query('//form[@action="'.route('admin.payments.cancel', $expired).'"]'));
        foreach ([$active, $closed, $paid] as $attempt) {
            $this->assertCount(0, $document->query('//form[@action="'.route('admin.payments.cancel', $attempt).'"]'));
        }
    }

    public function test_expense_list_has_one_title_compact_icons_and_keeps_estimates_only_in_detail(): void
    {
        $draft = EventExpense::factory()->create(['estimate_amount' => 900000, 'amount' => 850000]);
        $posted = EventExpense::factory()->create(['status' => 'posted']);
        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.expenses.index'))->assertOk()
            ->assertDontSee('Estimasi Acuan')->assertDontSee('Selisih Aktual');
        $document = $this->document($response->getContent());
        $this->assertCount(1, $document->query('//h1'));
        $this->assertCount(5, $document->query('//table/thead/tr/th'));
        foreach ([[$draft, 'warning', 2], [$posted, 'open', 1]] as [$expense, $badge, $actions]) {
            $row = $document->query('//tr[td[1][contains(text(),"'.$expense->reference.'")]]')->item(0);
            $this->assertNotNull($row);
            $this->assertCount(1, $document->query('./td[4]/span[contains(@class,"'.$badge.'")]', $row));
            $this->assertCount($actions, $document->query('./td[5]//a', $row));
            $this->assertSame(route('admin.expenses.show', $expense), $document->evaluate('string(./td[5]//a[1]/@href)', $row));
            foreach ($document->query('./td[5]//a', $row) as $icon) {
                $this->assertSame('', trim($icon->textContent));
                $this->assertCount(1, $document->query('.//*[local-name()="svg"][@width="16"]', $icon));
            }
        }
        $this->get(route('admin.expenses.show', $draft))->assertOk()->assertSee('900.000')->assertSee('850.000')->assertSee('-50.000');
        $this->assertSame(900000, $draft->fresh()->estimate_amount);
    }
}
