<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\EventExpense;
use App\Models\EventSchedule;
use App\Models\EventScheduleCost;
use App\Models\JournalLine;
use App\Models\User;
use App\Support\ExpensePosting;
use Carbon\CarbonImmutable;
use Database\Seeders\AccountSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ExpenseAccountingTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function admin(): User
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-07 10:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        return $admin;
    }

    private function input(bool $withEstimate = true): array
    {
        $schedule = EventSchedule::factory()->create();
        $cost = $withEstimate ? EventScheduleCost::factory()->for($schedule, 'schedule')->create(['name' => 'Konsumsi Tamu', 'amount' => 900000]) : null;

        return [
            'event_schedule_id' => $schedule->id, 'event_schedule_cost_id' => $cost?->id,
            'description' => 'Pembayaran konsumsi acara', 'paid_on' => '2026-11-06', 'amount' => 850000,
            'expense_account_id' => Account::factory()->create(['name' => 'Konsumsi Acara'])->id,
            'funding_account_id' => Account::factory()->bank()->create(['name' => 'Bank'])->id,
        ];
    }

    private function draft(array $data): EventExpense
    {
        $this->post('/admin/beban-acara', $data)->assertSessionHasNoErrors()->assertRedirect();

        return EventExpense::latest('id')->firstOrFail();
    }

    public function test_estimate_900000_actual_850000_creates_one_balanced_bank_journal_with_actual_date(): void
    {
        $admin = $this->admin();
        $data = $this->input();
        $this->get('/admin/beban-acara/create?schedule_id='.$data['event_schedule_id'].'&estimate_id='.$data['event_schedule_cost_id'])->assertOk()->assertSee('900.000')->assertSee('Konsumsi Tamu');
        $expense = $this->draft([...$data, 'status' => 'posted', 'posted_by' => 999, 'estimate_amount' => 1]);
        $this->assertSame('draft', $expense->status);
        $this->assertSame(900000, $expense->estimate_amount);
        $this->assertSame($admin->id, $expense->created_by);
        $this->assertDatabaseCount('journal_entries', 0);
        $this->get(route('admin.expenses.show', $expense))->assertOk()->assertSee('Draf belum membentuk jurnal')->assertSee('900.000')->assertSee('850.000')->assertSee('-50.000');

        $this->post(route('admin.expenses.post', $expense), ['confirm_paid' => 1, 'amount' => 900000])->assertSessionHasNoErrors()->assertRedirectToRoute('admin.expenses.show', $expense);
        $expense->refresh();
        $journal = $expense->journal;
        $this->assertSame('posted', $expense->status);
        $this->assertSame($admin->id, $expense->posted_by);
        $this->assertNotNull($expense->posted_at);
        $this->assertSame('2026-11-06', $journal->entry_date->format('Y-m-d'));
        $this->assertSame($expense->id, $journal->event_expense_id);
        $this->assertSame($data['event_schedule_id'], $journal->event_schedule_id);
        $this->assertSame(850000, $journal->lines->sum('debit'));
        $this->assertSame(850000, $journal->lines->sum('credit'));
        $this->assertSame([$data['expense_account_id'], $data['funding_account_id']], $journal->lines->pluck('account_id')->all());
        $this->assertSame([850000, 0], $journal->lines->pluck('debit')->all());
        $this->assertSame([0, 850000], $journal->lines->pluck('credit')->all());
        $this->assertSame(900000, EventScheduleCost::findOrFail($data['event_schedule_cost_id'])->amount);
        $this->get(route('admin.expenses.show', $expense))->assertOk()->assertSee($journal->reference)->assertSee('Total seimbang')->assertSee('baca saja')->assertDontSee('Posting Realisasi');
        $this->get('/admin/beban-acara')->assertOk()->assertSee($expense->reference)->assertSee('850.000')->assertDontSee('Selisih Aktual');
    }

    public function test_additional_expenses_without_estimate_can_be_posted_for_the_same_schedule(): void
    {
        $this->admin();
        $data = $this->input(false);
        Account::findOrFail($data['expense_account_id'])->update(['group' => Account::OPERATING_EXPENSE, 'name' => 'Promosi Acara']);
        Account::findOrFail($data['funding_account_id'])->update(['name' => 'Kas']);
        $first = $this->draft($data);
        $second = $this->draft([...$data, 'description' => 'Transport tambahan', 'amount' => 100000]);
        foreach ([$first, $second] as $expense) {
            $this->post(route('admin.expenses.post', $expense), ['confirm_paid' => 1])->assertSessionHasNoErrors();
            $this->assertNull($expense->fresh()->event_schedule_cost_id);
            $this->assertNull($expense->fresh()->estimate_amount);
            $this->assertSame($data['event_schedule_id'], $expense->journal->event_schedule_id);
        }
        $this->assertDatabaseCount('journal_entries', 2);
        $this->assertDatabaseCount('journal_lines', 4);
        $this->assertSame(Account::OPERATING_EXPENSE, $first->journal->lines->first()->account_group);
        $this->assertSame('Kas', $first->journal->lines->last()->account_name);
    }

    public function test_draft_edit_preserves_estimate_snapshot_and_never_creates_journal(): void
    {
        $this->admin();
        $data = $this->input();
        $expense = $this->draft($data);
        EventScheduleCost::findOrFail($data['event_schedule_cost_id'])->update(['amount' => 1000000]);
        $this->put(route('admin.expenses.update', $expense), [...$data, 'amount' => 800000, 'description' => 'Nominal setelah koreksi'])->assertSessionHasNoErrors();
        $this->assertSame(800000, $expense->fresh()->amount);
        $this->assertSame(900000, $expense->fresh()->estimate_amount);
        $this->get(route('admin.expenses.edit', $expense))->assertOk()->assertSee('800.000')->assertSee('Nominal setelah koreksi');
        $this->assertDatabaseCount('journal_entries', 0);
        $this->assertDatabaseCount('journal_lines', 0);
    }

    public function test_one_realization_per_estimate_and_cross_schedule_estimates_are_rejected(): void
    {
        $this->admin();
        $data = $this->input();
        $expense = $this->draft($data);
        $this->post('/admin/beban-acara', $data)->assertSessionHasErrors(['event_schedule_cost_id' => 'Baris estimasi ini sudah mempunyai realisasi. Buka realisasi yang ada.']);
        $other = EventSchedule::factory()->create();
        $this->post('/admin/beban-acara', [...$data, 'event_schedule_id' => $other->id])->assertSessionHasErrors('event_schedule_cost_id');
        $this->put(route('admin.expenses.update', $expense), [...$data, 'event_schedule_id' => $other->id])->assertSessionHasErrors('event_schedule_id');
        $this->assertDatabaseCount('event_expenses', 1);
        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_posting_requires_paid_confirmation_and_repeated_posting_keeps_same_journal(): void
    {
        $this->admin();
        $expense = $this->draft($this->input());
        $this->post(route('admin.expenses.post', $expense))->assertSessionHasErrors(['confirm_paid' => 'Konfirmasikan bahwa biaya ini sudah dibayar sebelum posting.']);
        $this->assertDatabaseCount('journal_entries', 0);
        $this->post(route('admin.expenses.post', $expense), ['confirm_paid' => 1])->assertSessionHasNoErrors();
        $reference = $expense->fresh()->journal->reference;
        $this->post(route('admin.expenses.post', $expense), ['confirm_paid' => 1])->assertSessionHasNoErrors();
        $this->assertSame($reference, $expense->fresh()->journal->reference);
        $this->assertDatabaseCount('journal_entries', 1);
        $this->assertDatabaseCount('journal_lines', 2);
    }

    public function test_posted_expense_cannot_be_changed_or_deleted_even_from_an_old_edit_form(): void
    {
        $this->admin();
        $data = $this->input();
        $expense = $this->draft($data);
        $this->get(route('admin.expenses.edit', $expense))->assertOk();
        $this->post(route('admin.expenses.post', $expense), ['confirm_paid' => 1]);
        $this->get(route('admin.expenses.edit', $expense))->assertRedirectToRoute('admin.expenses.show', $expense);
        $this->put(route('admin.expenses.update', $expense), [...$data, 'amount' => 1])->assertStatus(409);
        $this->delete(route('admin.expenses.show', $expense))->assertStatus(405);
        $this->assertSame(850000, $expense->fresh()->amount);
        $this->assertSame(850000, $expense->journal->lines->sum('debit'));
    }

    public static function invalidAccounts(): array
    {
        return ['debit group' => ['expense_account_id', 'group'], 'credit group' => ['funding_account_id', 'group'],
            'debit inactive' => ['expense_account_id', 'is_active'], 'credit inactive' => ['funding_account_id', 'is_active']];
    }

    private function invalidateAccount(array $data, string $field, string $attribute): void
    {
        Account::findOrFail($data[$field])->update([$attribute => $attribute === 'is_active' ? false : ($field === 'expense_account_id' ? Account::CASH_BANK : Account::DIRECT_EXPENSE)]);
    }

    #[DataProvider('invalidAccounts')]
    public function test_draft_rejects_wrong_group_or_inactive_accounts(string $field, string $attribute): void
    {
        $this->admin();
        $data = $this->input();
        $this->invalidateAccount($data, $field, $attribute);
        $this->post('/admin/beban-acara', $data)->assertSessionHasErrors($field);
        $this->assertDatabaseCount('event_expenses', 0);
        $this->assertDatabaseCount('journal_entries', 0);
    }

    #[DataProvider('invalidAccounts')]
    public function test_posting_rechecks_accounts_that_changed_after_draft_was_saved(string $field, string $attribute): void
    {
        $this->admin();
        $data = $this->input();
        $expense = $this->draft($data);
        $this->invalidateAccount($data, $field, $attribute);
        $this->post(route('admin.expenses.post', $expense), ['confirm_paid' => 1])->assertSessionHasErrors($field);
        $this->assertSame('draft', $expense->fresh()->status);
        $this->assertDatabaseCount('journal_entries', 0);
    }

    public static function invalidInputs(): array
    {
        return ['zero' => ['amount', 0], 'negative' => ['amount', -1], 'fraction' => ['amount', 850000.50],
            'malformed currency' => ['amount', '85.00'], 'over limit' => ['amount', '1000000000000'],
            'future date' => ['paid_on', '2026-11-08'], 'invalid date' => ['paid_on', '2026-02-31'],
            'missing description' => ['description', ''], 'long description' => ['description', str_repeat('A', 1001)],
            'missing schedule' => ['event_schedule_id', 999999], 'missing estimate' => ['event_schedule_cost_id', 999999],
            'missing account' => ['expense_account_id', 999999]];
    }

    #[DataProvider('invalidInputs')]
    public function test_invalid_expense_inputs_never_persist(string $field, mixed $value): void
    {
        $this->admin();
        $data = $this->input();
        $this->post('/admin/beban-acara', [...$data, $field => $value])->assertSessionHasErrors($field);
        $this->assertDatabaseCount('event_expenses', 0);
        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_account_pages_unique_code_validation_and_active_status_changes(): void
    {
        $this->admin();
        $this->get('/admin/daftar-akun')->assertOk()->assertSee('Belum ada akun');
        $this->get('/admin/daftar-akun/create')->assertOk()->assertSee('Tambah Akun');
        $data = ['code' => ' bank-01 ', 'name' => 'Bank Utama', 'group' => Account::CASH_BANK, 'is_active' => 1];
        $this->post('/admin/daftar-akun', $data)->assertSessionHasNoErrors()->assertRedirectToRoute('admin.accounts.index');
        $account = Account::firstOrFail();
        $this->assertSame('BANK-01', $account->code);
        $this->post('/admin/daftar-akun', $data)->assertSessionHasErrors(['code' => 'Kode akun sudah digunakan.']);
        $this->get(route('admin.accounts.edit', $account))->assertOk();
        $this->put(route('admin.accounts.update', $account), [...$data, 'is_active' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($account->fresh()->is_active);
        $this->post('/admin/daftar-akun', [])->assertSessionHasErrors(['code', 'name', 'group', 'is_active']);
        $this->post('/admin/daftar-akun', [...$data, 'code' => 'bad/code', 'group' => 'income', 'is_active' => 'invalid'])->assertSessionHasErrors(['code', 'group', 'is_active']);
        $this->delete('/admin/daftar-akun/'.$account->id)->assertSessionHasErrors('confirm');
        $this->assertModelExists($account);
    }

    public function test_used_accounts_preserve_identity_and_old_journal_names_after_rename_or_deactivation(): void
    {
        $this->admin();
        $data = $this->input();
        $expense = $this->draft($data);
        $bank = Account::findOrFail($data['funding_account_id']);
        $accountData = $bank->only(['code', 'name', 'group', 'is_active']);
        $this->put(route('admin.accounts.update', $bank), [...$accountData, 'code' => 'NEW-CODE'])->assertSessionHasErrors('code');
        $this->put(route('admin.accounts.update', $bank), [...$accountData, 'group' => Account::DIRECT_EXPENSE])->assertSessionHasErrors('code');
        $this->post(route('admin.expenses.post', $expense), ['confirm_paid' => 1])->assertSessionHasNoErrors();
        $this->put(route('admin.accounts.update', $bank), [...$accountData, 'name' => 'Bank Berganti Nama', 'is_active' => 0])->assertSessionHasNoErrors();
        $this->assertSame('Bank', $expense->fresh()->journal->lines->last()->account_name);
        $this->get(route('admin.expenses.show', $expense))->assertOk()->assertDontSee('Bank Berganti Nama')->assertSee(' · Bank');
        $this->post(route('admin.expenses.post', $expense), ['confirm_paid' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('journal_entries', 1);
    }

    public function test_account_seed_is_repeatable_and_never_overwrites_existing_accounts(): void
    {
        $account = Account::factory()->create(['code' => '1-102', 'name' => 'Bank Milik Hotel', 'is_active' => false]);
        $this->seed(AccountSeeder::class);
        $this->seed(AccountSeeder::class);
        $this->assertDatabaseCount('accounts', 5);
        $this->assertSame('Bank Milik Hotel', $account->fresh()->name);
        $this->assertFalse($account->fresh()->is_active);
    }

    public function test_filters_use_schedule_actual_payment_period_and_status(): void
    {
        $admin = $this->admin();
        $expense = $this->draft($this->input());
        $other = EventExpense::factory()->create(['paid_on' => '2026-11-05']);
        app(ExpensePosting::class)->post($expense, $admin->id);
        $this->get('/admin/beban-acara?schedule_id='.$expense->event_schedule_id.'&from=2026-11-06&to=2026-11-06&status=posted')
            ->assertOk()->assertSee($expense->reference)->assertDontSee($other->reference);
        $this->get('/admin/beban-acara?status=draft')->assertOk()->assertDontSee($expense->reference)->assertSee($other->reference);
        $this->get('/admin/beban-acara?to=2026-11-05')->assertOk()->assertDontSee($expense->reference)->assertSee($other->reference);
        $this->get('/admin/beban-acara?from=2026-11-06')->assertOk()->assertSee($expense->reference)->assertDontSee($other->reference);
        $this->get('/admin/beban-acara?from=2026-11-06&to=2026-11-05')->assertSessionHasErrors('to');
    }

    public function test_unbalanced_persisted_lines_roll_back_both_journal_and_status(): void
    {
        $this->admin();
        $expense = $this->draft($this->input());
        JournalLine::saving(function (JournalLine $line): void {
            if ($line->position === 2) {
                $line->credit = 849999;
            }
        });
        try {
            $this->post(route('admin.expenses.post', $expense), ['confirm_paid' => 1])->assertSessionHasErrors('journal');
        } finally {
            JournalLine::flushEventListeners();
        }
        $this->assertSame('draft', $expense->fresh()->status);
        $this->assertDatabaseCount('journal_entries', 0);
        $this->assertDatabaseCount('journal_lines', 0);
    }

    public function test_database_failure_while_marking_posted_rolls_back_the_entire_operation(): void
    {
        $this->admin();
        $expense = $this->draft($this->input());
        Exceptions::fake();
        EventExpense::updating(function (EventExpense $expense): void {
            if ($expense->status === 'posted') {
                throw new RuntimeException('Simulated expense persistence failure');
            }
        });
        try {
            $this->post(route('admin.expenses.post', $expense), ['confirm_paid' => 1])->assertStatus(500);
            Exceptions::assertReported(RuntimeException::class);
        } finally {
            EventExpense::flushEventListeners();
        }
        $this->assertSame('draft', $expense->fresh()->status);
        $this->assertDatabaseCount('journal_entries', 0);
        $this->assertDatabaseCount('journal_lines', 0);
    }

    public function test_account_and_expense_routes_are_restricted_to_admin(): void
    {
        $account = Account::factory()->create();
        $expense = EventExpense::factory()->create();
        $paths = [['get', '/admin/daftar-akun'], ['get', '/admin/daftar-akun/create'], ['post', '/admin/daftar-akun'],
            ['get', '/admin/daftar-akun/'.$account->id.'/edit'], ['put', '/admin/daftar-akun/'.$account->id],
            ['get', '/admin/beban-acara'], ['get', '/admin/beban-acara/create'], ['post', '/admin/beban-acara'],
            ['get', '/admin/beban-acara/'.$expense->id], ['get', '/admin/beban-acara/'.$expense->id.'/edit'],
            ['put', '/admin/beban-acara/'.$expense->id], ['post', '/admin/beban-acara/'.$expense->id.'/posting']];
        foreach ($paths as [$method, $path]) {
            $this->{$method}($path)->assertRedirectToRoute('admin.login');
        }
        $this->actingAs(User::factory()->create());
        foreach ($paths as [$method, $path]) {
            $this->{$method}($path)->assertForbidden();
        }
        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_posting_forms_keep_csrf_and_user_text_is_escaped(): void
    {
        $this->admin();
        $expense = $this->draft([...$this->input(), 'description' => '<script>alert(1)</script>']);
        $this->get(route('admin.expenses.show', $expense))->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->app->detectEnvironment(fn () => 'local');
        $this->post(route('admin.expenses.post', $expense), ['confirm_paid' => 1])->assertStatus(419);
        $this->post('/admin/daftar-akun', [])->assertStatus(419);
        $this->assertDatabaseCount('journal_entries', 0);
    }
}
