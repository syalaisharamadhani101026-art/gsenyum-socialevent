<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\EventCategory;
use App\Models\EventExpense;
use App\Models\EventMaster;
use App\Models\EventSchedule;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MasterDataTableTest extends TestCase
{
    use LazilyRefreshDatabase;

    public static function tables(): array
    {
        return [['categories', 'category'], ['masters', 'master'], ['accounts', 'account']];
    }

    private function record(string $table): EventCategory|EventMaster|Account
    {
        return match ($table) {
            'categories' => EventCategory::factory()->create(),
            'masters' => EventMaster::factory()->create(),
            'accounts' => Account::factory()->create(),
        };
    }

    private function useRecord(EventCategory|EventMaster|Account $record): void
    {
        match (true) {
            $record instanceof EventCategory => EventMaster::factory()->create(['event_category_id' => $record->id]),
            $record instanceof EventMaster => EventSchedule::factory()->for($record, 'master')->create(),
            $record instanceof Account => EventExpense::factory()->create(['expense_account_id' => $record->id]),
        };
    }

    private function document(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previousErrors = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        return new DOMXPath($document);
    }

    #[DataProvider('tables')]
    public function test_used_record_buttons_open_information_without_a_delete_form(string $table, string $errorKey): void
    {
        $record = $this->record($table);
        $this->useRecord($record);
        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.'.$table.'.index'))
            ->assertOk()->assertSee('master-data-table')->assertDontSee('action-reason')->assertDontSee('aria-disabled="true"', false);
        $xpath = $this->document($response->getContent());
        $buttons = $xpath->query('//table[contains(@class,"master-data-table")]//button[@data-delete-blocked]');

        $this->assertGreaterThan(0, $buttons->length);
        foreach ($buttons as $button) {
            $this->assertSame('button', $button->getAttribute('type'));
            $this->assertSame('dialog', $button->getAttribute('aria-haspopup'));
            $this->assertNotSame('', $button->getAttribute('data-delete-reason'));
            $this->assertSame(0, $xpath->query('.//form', $button->parentNode)->length);
            $this->assertSame('16', $xpath->query('.//svg', $button)->item(0)->getAttribute('width'));
        }
        $this->assertSame(1, $xpath->query('//dialog[@id="master-data-information"]//button')->length);
        $this->assertSame('Tutup', $xpath->query('//dialog[@id="master-data-information"]//button')->item(0)->textContent);
        $this->assertModelExists($record);
    }

    #[DataProvider('tables')]
    public function test_unused_records_require_confirmation_and_delete_only_after_acceptance(string $table, string $errorKey): void
    {
        $record = $this->record($table);
        $this->actingAs(User::factory()->admin()->create());
        $response = $this->get(route('admin.'.$table.'.index'))->assertOk()->assertDontSee('data-delete-blocked');
        $xpath = $this->document($response->getContent());
        $this->assertSame('Hapus', $xpath->query('//dialog[@id="status-confirmation"]//button[@data-accept-confirm]')->item(0)->textContent);
        $this->assertSame('Batal', $xpath->query('//dialog[@id="status-confirmation"]//button[@data-cancel-confirm]')->item(0)->textContent);
        $this->delete(route('admin.'.$table.'.destroy', $record))->assertSessionHasErrors('confirm');
        $this->assertModelExists($record);

        $this->delete(route('admin.'.$table.'.destroy', $record), ['confirm' => 1])->assertRedirectToRoute('admin.'.$table.'.index');
        $this->assertModelMissing($record);
    }

    #[DataProvider('tables')]
    public function test_usage_created_after_the_table_opens_is_rejected_and_its_server_reason_is_shown_in_a_popup(string $table, string $errorKey): void
    {
        $record = $this->record($table);
        $this->actingAs(User::factory()->admin()->create());
        $url = route('admin.'.$table.'.index');
        $this->get($url)->assertOk()->assertDontSee('data-delete-blocked');
        $this->useRecord($record);

        $this->from($url)->delete(route('admin.'.$table.'.destroy', $record), ['confirm' => 1])->assertRedirect($url);

        $page = $this->get($url)->assertOk();
        $xpath = $this->document($page->getContent());
        $message = $xpath->query('//dialog[@id="master-data-information"]')->item(0)->getAttribute('data-auto-information');
        $this->assertNotSame('', $message, 'The server deletion reason must reach the information dialog.');
        $this->assertStringContainsString(['category' => '1 master acara', 'master' => '1 jadwal', 'account' => 'akun beban'][$errorKey], $message);
        $this->assertModelExists($record);
    }

    public function test_other_admin_tables_keep_their_existing_table_and_confirmation_styles(): void
    {
        EventSchedule::factory()->create();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.schedules.index'))->assertOk()
            ->assertDontSee('master-data-table')->assertDontSee('js/master-data.js')->assertSee('Ya, Lanjutkan');
    }
}
