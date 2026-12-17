<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\EventExpense;
use App\Models\EventSchedule;
use App\Models\User;
use App\Support\ExpensePosting;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ExpenseReportWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function setupAdmin(): User
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-07 10:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        return $admin;
    }

    private function draft(User $admin, EventSchedule $schedule, Account $account, Account $bank, int $amount, string $paidOn = '2026-11-06'): EventExpense
    {
        return app(ExpensePosting::class)->saveDraft([
            'event_schedule_id' => $schedule->id, 'description' => 'Pembayaran acara', 'paid_on' => $paidOn,
            'amount' => $amount, 'expense_account_id' => $account->id, 'funding_account_id' => $bank->id,
        ], $admin->id);
    }

    private function document(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);

        return new DOMXPath($document);
    }

    public function test_report_combines_schedule_account_and_paid_dates_without_counting_drafts(): void
    {
        $admin = $this->setupAdmin();
        $schedule = EventSchedule::factory()->create(['title' => 'Gala Budaya']);
        $otherSchedule = EventSchedule::factory()->create(['title' => 'Lokakarya Kopi']);
        $direct = Account::factory()->create(['code' => '5001', 'name' => 'Konsumsi Acara']);
        $operating = Account::factory()->create(['code' => '5002', 'name' => 'Promosi Acara', 'group' => Account::OPERATING_EXPENSE]);
        $bank = Account::factory()->bank()->create(['code' => '1002']);
        $included = $this->draft($admin, $schedule, $direct, $bank, 850000);
        $otherAccount = $this->draft($admin, $schedule, $operating, $bank, 125000);
        $otherEvent = $this->draft($admin, $otherSchedule, $direct, $bank, 200000);
        $otherDate = $this->draft($admin, $schedule, $direct, $bank, 300000, '2026-10-31');
        $draft = $this->draft($admin, $schedule, $direct, $bank, 900000);
        foreach ([$included, $otherAccount, $otherEvent, $otherDate] as $expense) {
            app(ExpensePosting::class)->post($expense, $admin->id);
        }

        $filters = ['schedule_id' => $schedule->id, 'account_id' => $direct->id, 'from' => '2026-11-06', 'to' => '2026-11-06'];
        $response = $this->get(route('admin.reports.expenses', $filters))->assertOk()
            ->assertViewHas('totals', ['actual' => 850000, 'estimate' => 0, 'count' => 1])
            ->assertSee($included->reference)->assertDontSee($otherAccount->reference)
            ->assertDontSee($otherEvent->reference)->assertDontSee($otherDate->reference)->assertDontSee($draft->reference);
        $document = $this->document($response->getContent());
        $this->assertCount(1, $document->query('//h1'));
        $this->assertCount(8, $document->query('//table/thead/tr/th'));
        $this->assertSame('Referensi Beban', trim($document->evaluate('string(//table/thead/tr/th[2])')));
        $this->assertSame(route('admin.expenses.show', ['expense' => $included->id, 'report' => 'expenses', 'report_schedule_id' => $schedule->id,
            'report_account_id' => $direct->id, 'report_from' => '2026-11-06', 'report_to' => '2026-11-06']),
            $document->evaluate('string(//table/tbody/tr/td[2]/a/@href)'));
        $this->assertCount(1, $document->query('//table/tbody/tr/td[8]/a[@title="Lihat Detail"][@aria-label]'));
    }

    public function test_report_to_form_draft_detail_and_back_preserves_context_and_formats_rupiah(): void
    {
        $this->setupAdmin();
        $schedule = EventSchedule::factory()->create(['title' => 'Gala Budaya']);
        $direct = Account::factory()->create(['code' => '5001', 'name' => 'Honor Trainer']);
        $bank = Account::factory()->bank()->create(['code' => '1002', 'name' => 'Bank Hotel']);
        $reportContext = ['report' => 'expenses', 'report_schedule_id' => $schedule->id,
            'report_account_id' => $direct->id, 'report_from' => '2026-11-01', 'report_to' => '2026-11-30', 'report_page' => 2];
        $reportFilters = ['schedule_id' => $schedule->id, 'account_id' => $direct->id,
            'from' => '2026-11-01', 'to' => '2026-11-30', 'page' => 2];

        $form = $this->get(route('admin.expenses.create', $reportContext))->assertOk()
            ->assertSee('5001 · Honor Trainer')->assertSee('1002 · Bank Hotel')
            ->assertSee('Cari akun beban')->assertSee('data-rupiah-input', false);
        $this->assertCount(1, $this->document($form->getContent())->query('//h1'));
        $this->assertSame(route('admin.reports.expenses', $reportFilters), $form->viewData('returnUrl'));
        $this->post(route('admin.expenses.store', $reportContext), [
            'event_schedule_id' => $schedule->id, 'description' => 'Honor pemateri', 'paid_on' => '2026-11-06',
            'amount' => '1.250.000', 'expense_account_id' => $direct->id, 'funding_account_id' => $bank->id,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $expense = EventExpense::sole();
        $this->assertSame(1250000, $expense->amount);
        $this->assertSame('draft', $expense->status);
        $this->assertDatabaseCount('journal_entries', 0);
        $detailUrl = route('admin.expenses.show', ['expense' => $expense, ...$reportContext]);
        $this->get($detailUrl)->assertOk()->assertSee('1.250.000')->assertSee(route('admin.reports.expenses', $reportFilters));
        $this->get(route('admin.expenses.edit', ['expense' => $expense, ...$reportContext]))->assertOk()->assertSee('value="1.250.000"', false);
        $this->put(route('admin.expenses.update', ['expense' => $expense, ...$reportContext]), [
            'event_schedule_id' => $schedule->id, 'description' => 'Honor pemateri diperbarui', 'paid_on' => '2026-11-06',
            'amount' => '1.200.000', 'expense_account_id' => $direct->id, 'funding_account_id' => $bank->id,
        ])->assertSessionHasNoErrors()->assertRedirect($detailUrl);
        $this->assertSame(1200000, $expense->fresh()->amount);
        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_historical_account_uses_journal_snapshot_while_new_active_coa_appears_in_form(): void
    {
        $admin = $this->setupAdmin();
        $schedule = EventSchedule::factory()->create();
        $direct = Account::factory()->create(['code' => '5001', 'name' => 'Honor Lama']);
        $bank = Account::factory()->bank()->create(['code' => '1002', 'name' => 'Bank Lama']);
        $expense = $this->draft($admin, $schedule, $direct, $bank, 850000);
        app(ExpensePosting::class)->post($expense, $admin->id);
        $direct->update(['name' => 'Honor Baru', 'is_active' => false]);
        $bank->update(['name' => 'Bank Baru', 'is_active' => false]);
        $newAccount = Account::factory()->create(['code' => '5009', 'name' => 'Beban Baru']);

        $this->get(route('admin.reports.expenses', ['account_id' => $direct->id]))->assertOk()
            ->assertViewHas('totals', ['actual' => 850000, 'estimate' => 0, 'count' => 1])
            ->assertSee('5001 · Honor Lama')->assertSee('1002 · Bank Lama')
            ->assertSee('Honor Baru (Nonaktif)')->assertDontSee('Bank Baru');
        $this->get(route('admin.expenses.show', $expense))->assertOk()
            ->assertSee('5001 · Honor Lama')->assertSee('1002 · Bank Lama')->assertDontSee('Honor Baru');
        $this->get(route('admin.expenses.create', ['schedule_id' => $schedule->id]))->assertOk()
            ->assertSee('5009 · Beban Baru')->assertDontSee('Honor Baru (nonaktif; pilih akun lain)');
        $this->post(route('admin.expenses.store'), [
            'event_schedule_id' => $schedule->id, 'description' => 'Percobaan akun nonaktif', 'paid_on' => '2026-11-06',
            'amount' => 100000, 'expense_account_id' => $direct->id, 'funding_account_id' => $bank->id,
        ])->assertSessionHasErrors(['expense_account_id', 'funding_account_id']);
        $this->assertDatabaseCount('event_expenses', 1);
        $this->assertDatabaseCount('journal_entries', 1);
        $this->assertModelExists($newAccount);
    }

    public function test_paginated_report_keeps_global_total_and_filters_in_next_page(): void
    {
        $admin = $this->setupAdmin();
        $schedule = EventSchedule::factory()->create();
        $direct = Account::factory()->create();
        $bank = Account::factory()->bank()->create();
        for ($index = 0; $index < 16; $index++) {
            app(ExpensePosting::class)->post($this->draft($admin, $schedule, $direct, $bank, 10000), $admin->id);
        }

        $filters = ['schedule_id' => $schedule->id, 'account_id' => $direct->id, 'from' => '2026-11-01', 'to' => '2026-11-30'];
        $page = $this->get(route('admin.reports.expenses', $filters))->assertOk()
            ->assertViewHas('totals', ['actual' => 160000, 'estimate' => 0, 'count' => 16])
            ->assertViewHas('expenses', fn ($expenses): bool => $expenses->count() === 15 && $expenses->total() === 16);
        $next = $page->viewData('expenses')->nextPageUrl();
        parse_str(parse_url($next, PHP_URL_QUERY), $query);
        foreach ($filters as $key => $value) {
            $this->assertSame((string) $value, (string) $query[$key]);
        }
        $this->get($next)->assertOk()->assertViewHas('totals', ['actual' => 160000, 'estimate' => 0, 'count' => 16])
            ->assertViewHas('expenses', fn ($expenses): bool => $expenses->count() === 1);
    }

    public function test_wib_default_reset_open_period_invalid_range_and_admin_access(): void
    {
        $admin = $this->setupAdmin();
        $this->travelTo(CarbonImmutable::parse('2026-12-01 00:30:00', 'Asia/Jakarta'));
        $schedule = EventSchedule::factory()->create();
        $direct = Account::factory()->create();
        $bank = Account::factory()->bank()->create();
        $november = $this->draft($admin, $schedule, $direct, $bank, 250000, '2026-11-30');
        $december = $this->draft($admin, $schedule, $direct, $bank, 350000, '2026-12-01');
        foreach ([$november, $december] as $expense) {
            app(ExpensePosting::class)->post($expense, $admin->id);
        }

        $this->get(route('admin.reports.expenses'))->assertOk()
            ->assertViewHas('totals', ['actual' => 350000, 'estimate' => 0, 'count' => 1])
            ->assertSee('2026-12-01')->assertSee('2026-12-31')->assertSee($december->reference)->assertDontSee($november->reference);
        $this->get(route('admin.reports.expenses', ['to' => '2026-11-30']))->assertOk()
            ->assertViewHas('totals', ['actual' => 250000, 'estimate' => 0, 'count' => 1]);
        $this->getJson(route('admin.reports.expenses', ['from' => '2026-12-02', 'to' => '2026-12-01']))
            ->assertUnprocessable()->assertJsonValidationErrors('to');
        $journalCount = $december->journal()->count();
        $this->get(route('admin.expenses.show', $december))->assertOk();
        $this->assertSame($journalCount, $december->journal()->count());
        auth()->logout();
        $this->get(route('admin.reports.expenses'))->assertRedirectToRoute('admin.login');
        $this->get(route('admin.expenses.show', $december))->assertRedirectToRoute('admin.login');
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.reports.expenses'))->assertForbidden();
        $this->get(route('admin.expenses.show', $december))->assertForbidden();
    }
}
