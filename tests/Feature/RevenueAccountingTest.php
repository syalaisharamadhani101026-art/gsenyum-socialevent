<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\EventSchedule;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Models\SocialEventAccountMapping;
use App\Models\User;
use App\Support\EventCompletion;
use App\Support\MidtransGateway;
use App\Support\Payments;
use App\Support\RevenuePosting;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class RevenueAccountingTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function fixture(bool $mapping = true, string $environment = 'production'): array
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-28 10:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $accounts = $mapping ? SocialEventAccountMapping::factory()->create(['updated_by' => $admin->id]) : null;
        $schedule = EventSchedule::factory()->published()->create(['date' => '2026-12-05', 'start_time' => '13:00', 'end_time' => '15:00', 'price' => 300000]);
        $reservation = Reservation::factory()->for($schedule, 'schedule')->create(['unit_price' => 300000, 'total' => 300000, 'payment_hold' => true]);
        ReservationTicket::factory()->for($reservation)->create();
        $payment = PaymentAttempt::factory()->for($reservation)->create(['amount' => 300000, 'environment' => $environment]);

        return compact('admin', 'accounts', 'schedule', 'reservation', 'payment');
    }

    private function verify(array $fixture, array $extra = []): PaymentAttempt
    {
        $gateway = $this->mock(MidtransGateway::class);
        $gateway->shouldReceive('environment')->once()->andReturn($fixture['payment']->environment);
        $gateway->shouldReceive('status')->once()->andReturn([
            'order_id' => $fixture['payment']->order_id, 'gross_amount' => '300000.00', 'currency' => 'IDR',
            'transaction_status' => 'settlement', 'transaction_id' => 'verified-public-fixture-123', 'payment_type' => 'bank_transfer',
            'transaction_time' => '2026-11-27 09:00:00', 'settlement_time' => '2026-11-28 09:00:00', ...$extra,
        ]);

        return app(Payments::class)->reconcile($fixture['payment']);
    }

    public function test_november_advance_and_december_revenue_reconcile_with_ledger_and_traceable_sources(): void
    {
        $fixture = $this->fixture();
        $payment = $this->verify($fixture);
        $advance = JournalEntry::where('kind', 'advance')->with('lines')->sole();
        $this->assertSame('2026-11-28', $advance->entry_date->format('Y-m-d'));
        $this->assertSame('posted', $payment->advance_status);
        $this->assertSame('waiting_event', $payment->revenue_status);
        $this->assertSame($fixture['accounts']->receipt_account_id, $advance->lines[0]->account_id);
        $this->assertSame(300000, $advance->lines[0]->debit);
        $this->assertSame($fixture['accounts']->advance_account_id, $advance->lines[1]->account_id);
        $this->assertSame(300000, $advance->lines[1]->credit);
        $this->get(route('admin.reports.journal', ['from' => '2026-11-01', 'to' => '2026-11-30']))->assertOk()
            ->assertViewHas('totals', ['debit' => 300000, 'credit' => 300000])->assertSee($advance->reference);
        $this->get(route('admin.reports.journal', ['from' => '2026-12-01']))->assertOk()->assertViewHas('totals', ['debit' => 0, 'credit' => 0]);
        $this->get(route('admin.schedules.show', $fixture['schedule']))->assertOk()->assertSee('Belum Siap Dikonfirmasi');

        $this->travelTo(CarbonImmutable::parse('2026-12-06 09:00:00', 'Asia/Jakarta'));
        $this->get(route('admin.schedules.show', $fixture['schedule']))->assertOk()->assertSee('Siap Dikonfirmasi');
        $this->post(route('admin.schedules.complete', $fixture['schedule']), ['confirm' => 1, 'occurred_on' => '2026-12-05'])->assertRedirectToRoute('admin.schedules.show', $fixture['schedule']);
        $schedule = $fixture['schedule']->fresh();
        $this->assertSame('2026-12-05', $schedule->occurred_on->format('Y-m-d'));
        $this->assertSame('2026-12-06 09:00:00', $schedule->completed_at->format('Y-m-d H:i:s'));
        $this->assertSame($fixture['admin']->id, $schedule->completed_by);
        $this->assertSame('closed', $schedule->status);
        $revenue = JournalEntry::where('kind', 'revenue')->with('lines')->sole();
        $this->assertSame('2026-12-05', $revenue->entry_date->format('Y-m-d'));
        $this->assertSame($advance->id, $revenue->advance_journal_id);
        $this->assertSame($fixture['accounts']->advance_account_id, $revenue->lines[0]->account_id);
        $this->assertSame(300000, $revenue->lines[0]->debit);
        $this->assertSame($fixture['accounts']->revenue_account_id, $revenue->lines[1]->account_id);
        $this->assertSame(300000, $revenue->lines[1]->credit);
        $this->get(route('admin.journals.show', $revenue))->assertOk()->assertSee($payment->order_id)->assertSee($fixture['reservation']->code)
            ->assertSee($advance->reference)->assertSee($schedule->title)->assertSee('05/12/2026')->assertSee('06/12/2026');
        $this->get(route('admin.reports.journal', ['from' => '2026-12-01', 'to' => '2026-12-31']))->assertOk()
            ->assertViewHas('totals', ['debit' => 300000, 'credit' => 300000])->assertSee($revenue->reference)->assertDontSee($advance->reference);
        $this->get(route('admin.reports.ledger', ['account_id' => $fixture['accounts']->advance_account_id, 'from' => '2026-12-01', 'to' => '2026-12-31']))->assertOk()
            ->assertViewHas('opening', -300000)->assertViewHas('totals', ['debit' => 300000, 'credit' => 0])->assertViewHas('closing', 0);
        $this->get(route('admin.reports.ledger', ['account_id' => $fixture['accounts']->receipt_account_id, 'to' => '2026-11-30']))->assertOk()->assertViewHas('closing', 300000);
        $this->get(route('admin.reports.ledger', ['account_id' => $fixture['accounts']->revenue_account_id, 'from' => '2026-12-01']))->assertOk()->assertViewHas('closing', -300000);
        $bank = Account::factory()->bank()->create();
        $this->get(route('admin.reports.ledger', ['account_id' => $bank->id]))->assertOk()->assertViewHas('closing', 0);
        $this->get(route('admin.reports.expenses'))->assertOk()->assertViewHas('totals', ['actual' => 0, 'estimate' => 0, 'count' => 0]);
        $this->get(route('admin.revenue-mapping.edit'))->assertOk()->assertSee($revenue->reference)->assertSee($advance->reference);
    }

    public static function confirmationTimes(): array
    {
        return ['before 15 WIB' => ['14:59:59', false], 'at 15 WIB' => ['15:00:00', true]];
    }

    #[DataProvider('confirmationTimes')]
    public function test_server_checks_completion_at_exact_wib_finish_time(string $time, bool $allowed): void
    {
        $fixture = $this->fixture();
        $this->travelTo(CarbonImmutable::parse('2026-12-05 '.$time, 'Asia/Jakarta'));

        $response = $this->postJson(route('admin.schedules.complete', $fixture['schedule']), ['confirm' => 1, 'occurred_on' => '2026-12-05']);

        if ($allowed) {
            $response->assertRedirect();
            $this->assertNotNull($fixture['schedule']->fresh()->completed_at);
        } else {
            $response->assertUnprocessable()->assertJsonValidationErrors('completion');
            $this->assertNull($fixture['schedule']->fresh()->completed_at);
        }
        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_posting_failure_preserves_verified_payment_tickets_and_can_be_retried_without_duplicates(): void
    {
        $fixture = $this->fixture();
        Event::listen('eloquent.creating: '.JournalLine::class, function (JournalLine $line): void {
            if ($line->position === 2) {
                throw new RuntimeException('Simulated database write failure');
            }
        });

        $payment = $this->verify($fixture);

        $this->assertSame('success', $payment->status);
        $this->assertSame('failed', $payment->advance_status);
        $this->assertSame('confirmed', $fixture['reservation']->fresh()->status);
        $codes = $fixture['reservation']->tickets()->pluck('code')->all();
        $this->assertNotNull($codes[0]);
        $this->assertDatabaseCount('journal_entries', 0);
        $this->assertDatabaseCount('journal_lines', 0);
        $this->get(route('admin.revenue-mapping.edit'))->assertOk()->assertSee('Gagal posting')->assertSee('Proses Ulang Jurnal');
        Event::forget('eloquent.creating: '.JournalLine::class);
        $this->post(route('admin.payments.post-journal', $payment), ['confirm' => 1])->assertRedirect();
        $this->post(route('admin.payments.post-journal', $payment), ['confirm' => 1])->assertRedirect();
        $this->assertDatabaseCount('journal_entries', 1);
        $this->assertDatabaseCount('journal_lines', 2);
        $this->assertSame('posted', $payment->fresh()->advance_status);
        $this->assertSame($codes, $fixture['reservation']->tickets()->pluck('code')->all());
    }

    public function test_missing_mapping_can_be_set_explicitly_then_payment_retried(): void
    {
        $fixture = $this->fixture(false);
        $payment = $this->verify($fixture);
        $this->assertSame('review', $payment->advance_status);
        $this->assertSame('mapping', $payment->advance_problem);
        $this->assertSame('success', $payment->status);
        $mapping = SocialEventAccountMapping::factory()->make(['updated_by' => $fixture['admin']->id]);
        $this->put(route('admin.revenue-mapping.update'), $mapping->only(['receipt_account_id', 'advance_account_id', 'revenue_account_id']))->assertRedirect();
        $this->post(route('admin.payments.post-journal', $payment), ['confirm' => 1])->assertRedirect();
        $this->assertSame('posted', $payment->fresh()->advance_status);
        $this->assertDatabaseCount('journal_entries', 1);
    }

    public function test_sandbox_and_legacy_transactions_never_enter_operational_journals(): void
    {
        $fixture = $this->fixture(environment: 'sandbox');
        $payment = $this->verify($fixture);
        $this->assertSame('excluded', $payment->advance_status);
        $this->assertSame('success', $payment->status);
        $this->travelTo(CarbonImmutable::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));
        app(EventCompletion::class)->confirm($fixture['schedule'], '2026-12-05', $fixture['admin']->id);
        $this->post(route('admin.payments.post-journal', $payment), ['confirm' => 1])->assertRedirect();
        $this->assertDatabaseCount('journal_entries', 0);
        $this->assertSame('excluded', $payment->fresh()->revenue_status);
        $this->get(route('admin.schedules.show', $fixture['schedule']))->assertOk()->assertSee('Sandbox')
            ->assertSee(route('admin.reservations.show', $fixture['reservation']), false)->assertDontSee('Status Posting Jurnal');
        $this->get(route('admin.reservations.show', $fixture['reservation']))->assertOk()->assertSee('Sandbox / Demo')->assertDontSee('Proses Ulang Jurnal');
        $this->get(route('admin.revenue-mapping.edit'))->assertOk()->assertSee('di luar pembukuan operasional');
        $payment->forceFill(['environment' => 'unknown', 'advance_status' => 'legacy', 'revenue_status' => 'legacy'])->save();
        $this->postJson(route('admin.payments.post-journal', $payment), ['confirm' => 1])->assertUnprocessable()->assertJsonValidationErrors('accounting');
        app(RevenuePosting::class)->process($payment);
        $this->assertDatabaseCount('journal_entries', 0);
    }

    public static function invalidPayments(): array
    {
        return ['missing effective time' => [['settlement_time' => null], 'payment_date'],
            'invalid date' => [['settlement_time' => '2026-02-30 10:00:00'], 'payment_date'],
            'future date' => [['settlement_time' => '2026-12-01 10:00:00'], 'payment_date'],
            'missing provider reference' => [['transaction_id' => null], 'payment']];
    }

    #[DataProvider('invalidPayments')]
    public function test_unusable_accounting_data_does_not_invalidate_paid_tickets(array $extra, string $problem): void
    {
        $fixture = $this->fixture();
        $payment = $this->verify($fixture, $extra);

        $this->assertSame('success', $payment->status);
        $this->assertSame('review', $payment->advance_status);
        $this->assertSame($problem, $payment->advance_problem);
        $this->assertSame('confirmed', $fixture['reservation']->fresh()->status);
        $this->assertNotNull($fixture['reservation']->tickets()->sole()->code);
        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_repeated_confirmation_and_posting_are_idempotent_and_do_not_overwrite_confirmation(): void
    {
        $fixture = $this->fixture();
        $payment = $this->verify($fixture);
        $this->travelTo(CarbonImmutable::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));
        app(EventCompletion::class)->confirm($fixture['schedule'], '2026-12-05', $fixture['admin']->id);
        $original = $fixture['schedule']->fresh()->only(['completed_by', 'completed_at', 'occurred_on']);
        $references = JournalEntry::orderBy('id')->pluck('reference')->all();
        $otherAdmin = User::factory()->admin()->create();
        $this->actingAs($otherAdmin);
        $this->travel(1)->days();

        $this->post(route('admin.schedules.complete', $fixture['schedule']), ['confirm' => 1, 'occurred_on' => '2026-12-05'])->assertRedirect();
        $this->post(route('admin.payments.post-journal', $payment), ['confirm' => 1])->assertRedirect();
        $this->postJson(route('admin.schedules.complete', $fixture['schedule']), ['confirm' => 1, 'occurred_on' => '2026-12-06'])->assertUnprocessable()->assertJsonValidationErrors('occurred_on');

        $this->assertSame($references, JournalEntry::orderBy('id')->pluck('reference')->all());
        $this->assertSame($original['completed_by'], $fixture['schedule']->fresh()->completed_by);
        $this->assertTrue($original['completed_at']->equalTo($fixture['schedule']->fresh()->completed_at));
        $this->assertSame('posted', $payment->fresh()->revenue_status);
        $this->assertDatabaseCount('journal_entries', 2);
        $this->assertDatabaseCount('journal_lines', 4);
    }

    public function test_revenue_failure_preserves_event_confirmation_and_advance_for_safe_retry(): void
    {
        $fixture = $this->fixture();
        $payment = $this->verify($fixture);
        $this->travelTo(CarbonImmutable::parse('2026-12-06 09:00:00', 'Asia/Jakarta'));
        Account::whereKey($fixture['accounts']->revenue_account_id)->update(['is_active' => false]);

        $this->post(route('admin.schedules.complete', $fixture['schedule']), ['confirm' => 1, 'occurred_on' => '2026-12-05'])->assertRedirect();

        $this->assertNotNull($fixture['schedule']->fresh()->completed_at);
        $this->assertSame('review', $payment->fresh()->revenue_status);
        $this->assertSame('mapping', $payment->fresh()->revenue_problem);
        $this->assertDatabaseCount('journal_entries', 1);
        Account::whereKey($fixture['accounts']->revenue_account_id)->update(['is_active' => true]);
        $this->post(route('admin.payments.post-journal', $payment), ['confirm' => 1])->assertRedirect();
        $this->assertSame('2026-12-05', JournalEntry::where('kind', 'revenue')->sole()->entry_date->format('Y-m-d'));
        $this->assertSame('posted', $payment->fresh()->revenue_status);
        $this->assertDatabaseCount('journal_entries', 2);
    }

    public function test_revenue_uses_original_advance_liability_even_after_mapping_changes(): void
    {
        $fixture = $this->fixture();
        $this->verify($fixture);
        $newLiability = Account::factory()->create(['code' => '2002', 'name' => 'Uang Muka Baru', 'group' => Account::CUSTOMER_ADVANCE]);
        $fixture['accounts']->forceFill(['advance_account_id' => $newLiability->id])->save();
        $originalLiability = JournalEntry::where('kind', 'advance')->sole()->lines()->where('credit', 300000)->sole()->account_id;
        $this->travelTo(CarbonImmutable::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        app(EventCompletion::class)->confirm($fixture['schedule'], '2026-12-05', $fixture['admin']->id);

        $this->assertSame($originalLiability, JournalEntry::where('kind', 'revenue')->sole()->lines()->where('debit', 300000)->sole()->account_id);
    }

    public function test_revenue_is_not_created_from_corrupt_advance_or_review_payment(): void
    {
        $fixture = $this->fixture();
        $payment = $this->verify($fixture);
        $advance = JournalEntry::where('kind', 'advance')->sole();
        $advance->lines()->where('position', 2)->update(['credit' => 1]);
        $this->travelTo(CarbonImmutable::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        app(EventCompletion::class)->confirm($fixture['schedule'], '2026-12-05', $fixture['admin']->id);

        $this->assertSame('source', $payment->fresh()->revenue_problem);
        $this->assertDatabaseCount('journal_entries', 1);
        $advance->lines()->where('position', 2)->update(['credit' => 300000]);
        $payment->forceFill(['status' => 'review'])->save();
        app(RevenuePosting::class)->process($payment);
        $this->assertSame('payment', $payment->fresh()->revenue_problem);
        $this->assertDatabaseCount('journal_entries', 1);
    }

    public function test_wrong_or_inactive_mapping_is_rejected_and_used_account_identity_is_preserved(): void
    {
        $fixture = $this->fixture();
        $data = $fixture['accounts']->only(['receipt_account_id', 'advance_account_id', 'revenue_account_id']);
        $bank = Account::factory()->bank()->create();
        $this->putJson(route('admin.revenue-mapping.update'), [...$data, 'receipt_account_id' => $bank->id])->assertUnprocessable()->assertJsonValidationErrors('receipt_account_id');
        $inactive = Account::factory()->create(['group' => Account::EVENT_REVENUE, 'is_active' => false]);
        $this->putJson(route('admin.revenue-mapping.update'), [...$data, 'revenue_account_id' => $inactive->id])->assertUnprocessable()->assertJsonValidationErrors('revenue_account_id');
        $receipt = Account::findOrFail($fixture['accounts']->receipt_account_id);
        $this->putJson(route('admin.accounts.update', $receipt), ['code' => '1999', 'name' => $receipt->name, 'group' => $receipt->group, 'is_active' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertSame($data, $fixture['accounts']->fresh()->only(array_keys($data)));
    }

    public function test_draft_schedule_future_actual_date_and_missing_confirmation_are_rejected(): void
    {
        $fixture = $this->fixture();
        $this->travelTo(CarbonImmutable::parse('2026-12-06 09:00:00', 'Asia/Jakarta'));
        $fixture['schedule']->forceFill(['status' => 'draft'])->save();
        $this->postJson(route('admin.schedules.complete', $fixture['schedule']), ['confirm' => 1, 'occurred_on' => '2026-12-05'])
            ->assertUnprocessable()->assertJsonValidationErrors('completion');
        $fixture['schedule']->forceFill(['status' => 'published'])->save();
        $this->postJson(route('admin.schedules.complete', $fixture['schedule']), ['confirm' => 1, 'occurred_on' => '2026-12-07'])
            ->assertUnprocessable()->assertJsonValidationErrors('occurred_on');
        $this->postJson(route('admin.schedules.complete', $fixture['schedule']), ['occurred_on' => '2026-12-05'])
            ->assertUnprocessable()->assertJsonValidationErrors('confirm');
        $this->assertNull($fixture['schedule']->fresh()->completed_at);
        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_completed_schedule_cannot_be_edited_or_have_its_date_overwritten(): void
    {
        $fixture = $this->fixture();
        $this->travelTo(CarbonImmutable::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));
        app(EventCompletion::class)->confirm($fixture['schedule'], '2026-12-05', $fixture['admin']->id);
        $this->get(route('admin.schedules.edit', $fixture['schedule']))->assertRedirectToRoute('admin.schedules.show', $fixture['schedule']);
        $this->putJson(route('admin.schedules.update', $fixture['schedule']), ['date' => '2026-12-20', 'start_time' => '13:00', 'end_time' => '15:00',
            'location' => 'Ballroom', 'price' => 300000, 'capacity' => 80])->assertConflict();
        $this->assertSame('2026-12-05', $fixture['schedule']->fresh()->date->format('Y-m-d'));
    }

    public function test_new_accounting_routes_are_admin_only(): void
    {
        $fixture = $this->fixture();
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.revenue-mapping.edit'))->assertForbidden();
        $this->putJson(route('admin.revenue-mapping.update'), [])->assertForbidden();
        $this->get(route('admin.schedules.show', $fixture['schedule']))->assertForbidden();
        $this->postJson(route('admin.schedules.complete', $fixture['schedule']), ['confirm' => 1, 'occurred_on' => '2026-12-05'])->assertForbidden();
        $this->postJson(route('admin.payments.post-journal', $fixture['payment']), ['confirm' => 1])->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->get(route('admin.revenue-mapping.edit'))->assertRedirectToRoute('admin.login');
    }

    public function test_card_capture_uses_verified_transaction_time_while_bank_settlement_uses_settlement_time(): void
    {
        $fixture = $this->fixture();
        $payment = $this->verify($fixture, ['transaction_status' => 'capture', 'payment_type' => 'credit_card', 'fraud_status' => 'accept',
            'transaction_time' => '2026-11-28 08:00:00', 'settlement_time' => null]);

        $this->assertSame('transaction_time', $payment->effective_time_source);
        $this->assertSame('2026-11-28 08:00:00', $payment->effective_paid_at->format('Y-m-d H:i:s'));
        $this->assertSame('posted', $payment->advance_status);
        $this->assertDatabaseCount('journal_entries', 1);
    }

    public function test_payment_after_event_start_is_flagged_for_review_without_advance_or_revenue(): void
    {
        $fixture = $this->fixture();
        $this->travelTo(CarbonImmutable::parse('2026-12-05 16:00:00', 'Asia/Jakarta'));

        $payment = $this->verify($fixture, ['settlement_time' => '2026-12-05 14:00:00']);
        app(EventCompletion::class)->confirm($fixture['schedule'], '2026-12-05', $fixture['admin']->id);

        $this->assertSame('success', $payment->status);
        $this->assertSame('not_advance', $payment->advance_problem);
        $this->assertSame('confirmed', $fixture['reservation']->fresh()->status);
        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_confirmation_uses_actual_occurrence_date_instead_of_scheduled_or_confirmation_date(): void
    {
        $fixture = $this->fixture();
        $this->verify($fixture);
        $this->travelTo(CarbonImmutable::parse('2026-12-06 09:00:00', 'Asia/Jakarta'));

        app(EventCompletion::class)->confirm($fixture['schedule'], '2026-12-04', $fixture['admin']->id);

        $this->assertSame('2026-12-04', JournalEntry::where('kind', 'revenue')->sole()->entry_date->format('Y-m-d'));
    }

    public function test_valid_journal_source_is_required_and_same_payment_cannot_create_another_reservation_journal(): void
    {
        $fixture = $this->fixture();
        $payment = $this->verify($fixture);
        $second = PaymentAttempt::factory()->for($fixture['reservation'])->operationalVerified()->create(['amount' => 300000]);

        app(RevenuePosting::class)->process($second);

        $this->assertSame('review', $second->fresh()->advance_status);
        $this->assertSame('source', $second->fresh()->advance_problem);
        $this->assertSame($payment->id, JournalEntry::sole()->payment_attempt_id);
        $this->assertDatabaseCount('journal_entries', 1);
    }

    public function test_second_line_failure_during_revenue_rolls_back_only_revenue_journal(): void
    {
        $fixture = $this->fixture();
        $payment = $this->verify($fixture);
        $advanceId = JournalEntry::sole()->id;
        Event::listen('eloquent.creating: '.JournalLine::class, function (JournalLine $line): void {
            if ($line->position === 2) {
                throw new RuntimeException('Simulated recognition write failure');
            }
        });
        $this->travelTo(CarbonImmutable::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        app(EventCompletion::class)->confirm($fixture['schedule'], '2026-12-05', $fixture['admin']->id);

        $this->assertSame('failed', $payment->fresh()->revenue_status);
        $this->assertDatabaseCount('journal_entries', 1);
        $this->assertDatabaseCount('journal_lines', 2);
        $this->assertSame($advanceId, JournalEntry::sole()->id);
        Event::forget('eloquent.creating: '.JournalLine::class);
        app(RevenuePosting::class)->process($payment);
        $this->assertSame('posted', $payment->fresh()->revenue_status);
        $this->assertDatabaseCount('journal_entries', 2);
    }

    public function test_new_backend_verification_can_recover_missing_timestamp_without_reissuing_tickets(): void
    {
        $fixture = $this->fixture();
        $gateway = $this->mock(MidtransGateway::class);
        $gateway->shouldReceive('environment')->twice()->andReturn('production');
        $data = ['order_id' => $fixture['payment']->order_id, 'gross_amount' => '300000.00', 'transaction_status' => 'settlement',
            'transaction_id' => 'verified-example', 'payment_type' => 'bank_transfer'];
        $gateway->shouldReceive('status')->twice()->andReturn($data, [...$data, 'settlement_time' => '2026-11-28 09:00:00']);
        $payment = app(Payments::class)->reconcile($fixture['payment']);
        $codes = $fixture['reservation']->tickets()->pluck('code')->all();
        $this->assertSame('payment_date', $payment->advance_problem);

        $verified = app(Payments::class)->reconcile($payment);

        $this->assertSame('posted', $verified->advance_status);
        $this->assertSame($codes, $fixture['reservation']->tickets()->pluck('code')->all());
        $this->assertDatabaseCount('journal_entries', 1);
    }

    public function test_accounting_reports_exclude_sandbox_sources_even_if_a_fixture_contains_a_journal(): void
    {
        $fixture = $this->fixture();
        $payment = $this->verify($fixture);
        $payment->forceFill(['environment' => 'sandbox'])->save();

        $this->get(route('admin.reports.journal'))->assertOk()->assertViewHas('totals', ['debit' => 0, 'credit' => 0]);
        $this->get(route('admin.reports.ledger', ['account_id' => $fixture['accounts']->receipt_account_id]))->assertOk()->assertViewHas('closing', 0);
        $this->assertDatabaseCount('journal_entries', 1);
    }
}
