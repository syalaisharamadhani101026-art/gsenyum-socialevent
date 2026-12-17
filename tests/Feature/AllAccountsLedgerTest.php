<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\EventSchedule;
use App\Models\JournalEntry;
use App\Models\User;
use App\Support\AccountingReports;
use App\Support\ExpensePosting;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AllAccountsLedgerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function context(): array
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-08 10:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        return ['admin' => $admin, 'bank' => Account::factory()->bank()->create(['code' => '1002', 'name' => 'Bank']),
            'expense' => Account::factory()->create(['code' => '5001', 'name' => 'Beban Historis']),
            'schedule' => EventSchedule::factory()->create()];
    }

    private function postExpense(array $context, int $amount, string $date = '2026-11-06'): void
    {
        $posting = app(ExpensePosting::class);
        $draft = $posting->saveDraft(['event_schedule_id' => $context['schedule']->id, 'description' => 'Realisasi uji Buku Besar',
            'paid_on' => $date, 'amount' => $amount, 'expense_account_id' => $context['expense']->id, 'funding_account_id' => $context['bank']->id],
            $context['admin']->id);
        $posting->post($draft, $context['admin']->id);
    }

    public function test_all_accounts_opens_current_month_with_relevant_accounts_and_matches_single_account_balances(): void
    {
        $context = $this->context();
        $this->postExpense($context, 100000, '2026-10-31');
        $this->postExpense($context, 850000);
        $context['expense']->update(['name' => 'Nama Akun Terkini', 'is_active' => false]);
        Account::factory()->create(['name' => 'Tidak pernah digunakan']);

        $response = $this->get(route('admin.reports.ledger'))->assertOk()->assertSee('Semua Akun')
            ->assertSee('Beban Historis')->assertSee('Akun nonaktif dengan riwayat jurnal')
            ->assertViewHas('filters', fn ($filters): bool => $filters['from'] === '2026-11-01' && $filters['to'] === '2026-11-30')
            ->assertViewHas('account', null)->assertViewHas('accountSections', fn ($sections): bool => $sections->total() === 2);
        $sections = $response->viewData('accountSections');
        $this->assertSame(['1002', '5001'], $sections->pluck('code')->all());
        foreach ($sections as $section) {
            $single = app(AccountingReports::class)->ledger(['from' => '2026-11-01', 'to' => '2026-11-30', 'account_id' => $section->id]);
            $this->assertSame($single['opening'], $section->opening);
            $this->assertSame($single['closing'], $section->closing);
            $this->assertSame($single['totals'], ['debit' => $section->period_debit, 'credit' => $section->period_credit]);
        }
        $this->assertSame(-100000, $sections->first()->opening);
        $this->assertSame(-950000, $sections->first()->closing);
    }

    public function test_opening_only_accounts_are_compact_and_zero_balance_accounts_are_hidden(): void
    {
        $context = $this->context();
        $openingOnly = Account::factory()->create(['name' => 'Saldo dibawa saja']);
        $this->postExpense([...$context, 'expense' => $openingOnly], 200000, '2026-10-31');
        $openingOnly->update(['is_active' => false]);
        $zero = Account::factory()->create(['name' => 'Saldo nol dari riwayat']);
        $this->postExpense([...$context, 'expense' => $zero], 100, '2026-10-30');
        $this->postExpense([...$context, 'expense' => $zero], 100, '2026-10-31');
        $journal = JournalEntry::orderByDesc('id')->firstOrFail();
        foreach ($journal->lines as $line) {
            $line->forceFill(['debit' => $line->credit, 'credit' => $line->debit])->save();
        }

        $response = $this->get(route('admin.reports.ledger'))->assertOk()
            ->assertSee('Tidak ada mutasi; saldo awal dibawa sebagai saldo akhir periode.');
        $sections = $response->viewData('accountSections');
        $this->assertSame(2, $sections->total());
        $this->assertFalse($sections->contains('id', $zero->id));
        $section = $sections->firstWhere('id', $openingOnly->id);
        $this->assertSame(200000, $section->opening);
        $this->assertSame(200000, $section->closing);
        $this->assertSame(0, $section->period_count);
        $this->assertCount(0, $section->journalLines);
        $xpath = $this->document($response->getContent());
        $this->assertSame(0, $xpath->query('//section[@data-account-id="'.$openingOnly->id.'"]//table')->length);
    }

    public function test_schedule_without_data_is_empty_and_does_not_include_other_schedules_opening(): void
    {
        $context = $this->context();
        $this->postExpense($context, 100000, '2026-10-31');
        $this->postExpense($context, 850000);
        $other = EventSchedule::factory()->create();

        $this->get(route('admin.reports.ledger', ['schedule_id' => $other->id]))->assertOk()
            ->assertSee('Tidak ada mutasi atau saldo pada periode ini.')
            ->assertViewHas('accountSections', fn ($sections): bool => $sections->total() === 0);
    }

    public function test_preview_is_limited_and_full_account_keeps_totals_pagination_and_context(): void
    {
        $context = $this->context();
        $this->postExpense($context, 100, '2026-10-31');
        for ($index = 0; $index < 17; $index++) {
            $this->postExpense($context, 10);
        }
        $response = $this->get(route('admin.reports.ledger', ['schedule_id' => $context['schedule']->id]))->assertOk();
        foreach ($response->viewData('accountSections') as $section) {
            $this->assertCount(5, $section->journalLines);
            $this->assertSame(17, $section->period_count);
        }
        $bank = $response->viewData('accountSections')->firstWhere('id', $context['bank']->id);
        $this->assertSame(-270, $bank->closing);
        $this->assertSame([-110, -120, -130, -140, -150], $bank->journalLines->pluck('running_balance')->all());
        $xpath = $this->document($response->getContent());
        $detailUrl = $xpath->query('//section[@data-account-id="'.$bank->id.'"]//a[contains(@class,"ledger-detail-link")]')->item(0)->getAttribute('href');
        $detail = $this->get($detailUrl)->assertOk()->assertViewHas('opening', -100)->assertViewHas('closing', -270);
        $this->get($detail->viewData('lines')->nextPageUrl())->assertOk()->assertViewHas('pageOpening', -250)
            ->assertViewHas('closing', -270)->assertSee('Saldo dibawa dari halaman sebelumnya');
        $journalUrl = $xpath->query('//section[@data-account-id="'.$bank->id.'"]//a[contains(@href,"/admin/jurnal-umum/")]')->item(0)->getAttribute('href');
        $this->get($journalUrl)->assertOk()->assertViewHas('returnUrl', route('admin.reports.ledger', [
            'from' => '2026-11-01', 'to' => '2026-11-30', 'schedule_id' => $context['schedule']->id]));
    }

    public function test_account_pages_and_query_count_stay_bounded_as_relevant_accounts_increase(): void
    {
        $context = $this->context();
        $this->postExpense($context, 10);
        DB::enableQueryLog();
        DB::flushQueryLog();
        app(AccountingReports::class)->ledger(['from' => '2026-11-01', 'to' => '2026-11-30']);
        $smallQueryCount = count(DB::getQueryLog());
        DB::disableQueryLog();
        for ($index = 0; $index < 12; $index++) {
            $account = Account::factory()->create();
            $this->postExpense([...$context, 'expense' => $account], 10);
        }
        DB::enableQueryLog();
        DB::flushQueryLog();
        $sections = app(AccountingReports::class)->ledger(['from' => '2026-11-01', 'to' => '2026-11-30'])['accountSections'];
        $largeQueryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame(14, $sections->total());
        $this->assertCount(10, $sections);
        $this->assertSame($smallQueryCount, $largeQueryCount);
        $this->assertLessThanOrEqual(10, $largeQueryCount);
        $this->assertStringContainsString('from=2026-11-01', $sections->nextPageUrl());
        $this->get(route('admin.reports.ledger', ['from' => '2026-11-01', 'to' => '2026-11-30', 'page' => 2]))->assertOk()
            ->assertViewHas('accountSections', fn ($page): bool => $page->total() === 14 && $page->count() === 4);
    }

    public function test_open_ended_manual_period_has_no_opening_and_includes_prior_mutations(): void
    {
        $context = $this->context();
        $this->postExpense($context, 100, '2026-10-31');
        $this->postExpense($context, 850);

        $response = $this->get(route('admin.reports.ledger', ['to' => '2026-11-30']))->assertOk();
        $bank = $response->viewData('accountSections')->firstWhere('id', $context['bank']->id);
        $this->assertSame(0, $bank->opening);
        $this->assertSame(950, $bank->period_credit);
        $this->assertSame(-950, $bank->closing);
    }

    public function test_out_of_range_account_page_is_not_reported_as_empty_period(): void
    {
        $context = $this->context();
        $this->postExpense($context, 850000);

        $this->get(route('admin.reports.ledger', ['page' => 99]))->assertOk()
            ->assertViewHas('accountSections', fn ($sections): bool => $sections->total() === 2 && $sections->isEmpty())
            ->assertSee('Tidak ada akun pada halaman ini.')->assertSee('Kembali ke halaman pertama')
            ->assertDontSee('Tidak ada mutasi atau saldo pada periode ini.');
    }

    public static function reports(): array
    {
        return ['journal' => ['journal', 'Jurnal Umum'], 'ledger' => ['ledger', 'Buku Besar'],
            'expenses' => ['expenses', 'Laporan Beban'], 'revenue' => ['revenue', 'Laporan Pendapatan'], 'profit loss' => ['profit-loss', 'Laba Rugi']];
    }

    #[DataProvider('reports')]
    public function test_report_has_one_primary_heading_and_keeps_breadcrumb_and_profile(string $report, string $title): void
    {
        $context = $this->context();

        $response = $this->get(route('admin.reports.'.$report))->assertOk()->assertSee($context['admin']->name)->assertSee('Laporan Keuangan');
        $xpath = $this->document($response->getContent());
        $this->assertSame(1, $xpath->query('//h1')->length);
        $this->assertSame($title, trim($xpath->query('//main//header[contains(@class,"financial-report-heading")]/h1')->item(0)->textContent));
        $this->assertSame(0, $xpath->query('//header[contains(@class,"admin-header")]//h1')->length);
    }

    public function test_non_report_admin_pages_keep_their_layout_heading(): void
    {
        $this->context();

        $response = $this->get(route('admin.masters.index'))->assertOk();
        $xpath = $this->document($response->getContent());
        $this->assertSame(1, $xpath->query('//header[contains(@class,"admin-header")]//h1')->length);
    }

    private function document(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return new DOMXPath($document);
    }
}
