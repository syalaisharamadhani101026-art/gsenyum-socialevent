<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\EventCategory;
use App\Models\EventExpense;
use App\Models\EventMaster;
use App\Models\EventMasterCost;
use App\Models\EventSchedule;
use App\Models\JournalLine;
use App\Models\Reservation;
use App\Models\SocialEventAccountMapping;
use App\Models\User;
use App\Support\AdminNavigation;
use DOMDocument;
use DOMXPath;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class MasterDataRevisionTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function photo(string $name = 'photo.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jN7sAAAAASUVORK5CYII='));
    }

    private function masterInput(?EventCategory $category = null): array
    {
        return ['title' => 'Gala Budaya', 'event_category_id' => ($category ?? EventCategory::factory()->create())->id,
            'description' => 'Deskripsi acara', 'costs' => [['name' => 'Konsumsi', 'amount' => '2.400.000']]];
    }

    private function scheduleInput(EventMaster $master): array
    {
        return ['event_master_id' => $master->id, 'date' => now('Asia/Jakarta')->addDays(3)->format('Y-m-d'),
            'start_time' => '18:00', 'end_time' => '21:00', 'location' => 'Ballroom', 'price' => 100000, 'capacity' => 30,
            'costs' => $master->costs->map(fn ($cost): array => ['id' => $cost->id, 'amount' => '2.400.000'])->all()];
    }

    public function test_master_forms_only_offer_optional_photo_upload_and_icon_removal_for_saved_and_new_rows(): void
    {
        $master = EventMaster::factory()->has(EventMasterCost::factory()->count(2), 'costs')->create();
        $this->actingAs(User::factory()->admin()->create());
        foreach ([route('admin.masters.create') => 1, route('admin.masters.edit', $master) => 3] as $url => $buttons) {
            $page = $this->get($url)->assertOk()->assertDontSee('Ilustrasi bawaan')->assertDontSee('name="image"', false)
                ->assertSee('master-event-form')->assertSee('Upload foto acara');
            $document = new DOMDocument;
            $previousErrors = libxml_use_internal_errors(true);
            $document->loadHTML('<?xml encoding="UTF-8">'.$page->getContent());
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
            $xpath = new DOMXPath($document);
            $photo = $xpath->query('//input[@name="photo"]')->item(0);
            $this->assertFalse($photo->hasAttribute('required'));
            $this->assertStringContainsString('span-full', $photo->parentNode->getAttribute('class'));
            $removeButtons = $xpath->query('//div[@data-cost-row]//button[@data-remove-cost]');
            $this->assertSame($buttons, $removeButtons->length);
            foreach ($removeButtons as $button) {
                $this->assertSame('button', $button->getAttribute('type'));
                $this->assertSame('Hapus baris biaya', $button->getAttribute('aria-label'));
                $this->assertSame('', trim($button->textContent));
                $this->assertStringContainsString('cost-amount-actions', $button->parentNode->getAttribute('class'));
                $this->assertSame('16', $xpath->query('.//svg', $button)->item(0)->getAttribute('width'));
            }
        }
    }

    public function test_no_upload_uses_the_default_for_new_masters_and_preserves_existing_master_and_schedule_images(): void
    {
        $input = $this->masterInput();
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.masters.store'), $input)->assertSessionHasNoErrors();
        $master = EventMaster::sole();
        $this->assertSame('images/events/gala.jpg', $master->image);
        $master->update(['image' => 'images/events/workshop.jpg']);
        $schedule = EventSchedule::factory()->published()->for($master, 'master')->create(['image' => 'images/events/dining.jpg']);

        $this->put(route('admin.masters.update', $master), $input)->assertSessionHasNoErrors();

        $this->assertSame('images/events/workshop.jpg', $master->fresh()->image);
        $this->assertSame('images/events/dining.jpg', $schedule->fresh()->image);
        $this->get(route('events.show', $schedule->slug))->assertOk()->assertSee('images/events/dining.jpg');
    }

    public function test_submitted_illustration_selection_cannot_replace_a_stored_image(): void
    {
        $master = EventMaster::factory()->create(['image' => 'storage/event-masters/existing.png']);
        $this->actingAs(User::factory()->admin()->create())->put(route('admin.masters.update', $master), [
            ...$this->masterInput(), 'image' => 'images/events/workshop.jpg',
        ])->assertSessionHasErrors(['image' => 'Gunakan Upload foto acara untuk mengganti gambar.']);
        $this->assertSame('storage/event-masters/existing.png', $master->fresh()->image);
    }

    public function test_category_crud_normalizes_spaces_and_case_and_prevents_deleting_a_used_category(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('admin.categories.index'))->assertOk()->assertSee('Belum ada kategori');
        $this->get(route('admin.categories.create'))->assertOk()->assertSee('Nama kategori');
        $this->post(route('admin.categories.store'), ['name' => "  Kuliner\t &   Budaya  "])->assertSessionHasNoErrors();
        $category = EventCategory::sole();
        $this->assertSame('Kuliner & Budaya', $category->name);
        $this->post(route('admin.categories.store'), ['name' => 'KULINER & BUDAYA'])->assertSessionHasErrors('name');
        $this->put(route('admin.categories.update', $category), ['name' => 'Budaya Baru'])->assertSessionHasNoErrors();
        $this->get(route('admin.categories.edit', $category))->assertOk()->assertSee('Budaya Baru');
        $this->delete(route('admin.categories.destroy', $category))->assertSessionHasErrors('confirm');
        $this->post(route('admin.masters.store'), $this->masterInput($category))->assertSessionHasNoErrors();
        $this->get(route('admin.categories.index'))->assertOk()->assertSee('Kategori acara tidak bisa dihapus karena digunakan oleh 1 master acara.');
        $this->delete(route('admin.categories.destroy', $category), ['confirm' => 1])->assertSessionHasErrors('category');
        $this->assertModelExists($category);
        $unused = EventCategory::factory()->create();
        $this->delete(route('admin.categories.destroy', $unused), ['confirm' => 1])->assertRedirectToRoute('admin.categories.index');
        $this->assertModelMissing($unused);
    }

    public function test_category_normalized_uniqueness_is_enforced_by_the_database(): void
    {
        EventCategory::factory()->create(['name' => 'Kuliner & Budaya']);

        $this->expectException(UniqueConstraintViolationException::class);
        EventCategory::factory()->create(['name' => " KULINER \u{00a0}&  budaya "]);
    }

    public function test_migration_backfills_legacy_text_without_guessing_spellings_or_changing_snapshots(): void
    {
        $migration = require database_path('migrations/2026_11_09_212649_create_event_categories_and_link_masters.php');
        $migration->down();
        $first = EventMaster::factory()->create(['category' => ' Kuliner   & Budaya ']);
        $same = EventMaster::factory()->create(['category' => 'KULINER & BUDAYA']);
        $different = EventMaster::factory()->create(['category' => 'Kuliner dan Budaya']);
        $blank = EventMaster::factory()->create(['category' => '   ']);
        $cost = EventMasterCost::factory()->for($first, 'master')->create(['amount' => 900000]);
        $schedule = EventSchedule::factory()->for($first, 'master')->create(['category' => 'Kategori Salinan Lama']);
        $before = $schedule->fresh()->getAttributes();
        $migration->up();
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));

        $this->assertSame($first->fresh()->event_category_id, $same->fresh()->event_category_id);
        $this->assertNotSame($first->fresh()->event_category_id, $different->fresh()->event_category_id);
        $this->assertNull($blank->fresh()->event_category_id);
        $this->assertSame('   ', $blank->fresh()->category);
        $this->assertSame(' Kuliner   & Budaya ', $first->fresh()->category);
        $this->assertSame('Kuliner & Budaya', $first->fresh()->categoryName());
        $this->assertDatabaseCount('event_categories', 2);
        $this->assertSame($before, $schedule->fresh()->getAttributes());
        $this->assertSame(900000, $cost->fresh()->amount);
    }

    public function test_photo_category_and_estimate_snapshots_survive_master_changes_and_publication(): void
    {
        Storage::fake('public');
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 11, 9)->startOfDay());
        $this->actingAs(User::factory()->admin()->create());
        $category = EventCategory::factory()->create(['name' => 'Budaya']);
        $this->get(route('admin.masters.create'))->assertOk()->assertSee('name="event_category_id"', false)->assertSee('Budaya')->assertSee('multipart/form-data');
        $this->post(route('admin.masters.store'), [...$this->masterInput($category), 'photo' => $this->photo()])->assertSessionHasNoErrors();
        $master = EventMaster::with('costs')->sole();
        $oldImage = $master->image;
        Storage::disk('public')->assertExists(substr($oldImage, 8));
        $this->assertSame(2400000, $master->costs->sole()->amount);
        $this->get(route('admin.schedules.create', ['master_id' => $master->id]))->assertOk()->assertSee('2.400.000');
        $this->post(route('admin.schedules.store'), $this->scheduleInput($master))->assertSessionHasNoErrors();
        $first = EventSchedule::sole();
        $this->post(route('admin.schedules.store'), $this->scheduleInput($master))->assertSessionHasNoErrors();
        $second = EventSchedule::latest('id')->firstOrFail();
        $this->put(route('admin.categories.update', $category), ['name' => 'Budaya Baru'])->assertSessionHasNoErrors();
        $this->put(route('admin.masters.update', $master), [...$this->masterInput($category), 'photo' => $this->photo('baru.png'),
            'costs' => [['name' => 'Dekorasi Baru', 'amount' => '900.000']]])->assertSessionHasNoErrors();
        $newImage = $master->fresh()->image;
        $this->assertNotSame($oldImage, $newImage);
        Storage::disk('public')->assertExists([substr($oldImage, 8), substr($newImage, 8)]);
        foreach ([$first, $second] as $schedule) {
            $this->assertSame($oldImage, $schedule->fresh()->image);
            $this->assertSame('Budaya', $schedule->fresh()->category);
            $this->assertSame(2400000, $schedule->costs->sole()->amount);
        }
        $this->post(route('admin.schedules.store'), $this->scheduleInput($master->fresh()->load('costs')))->assertSessionHasNoErrors();
        $latest = EventSchedule::latest('id')->firstOrFail();
        $this->assertSame('Budaya Baru', $latest->category);
        $this->assertSame($newImage, $latest->image);
        $this->post(route('admin.schedules.publish', $latest), ['confirm' => 1])->assertSessionHasNoErrors();
        $this->get(route('events.index'))->assertOk()->assertSee($newImage)->assertDontSee($oldImage);
        $this->get(route('events.show', $latest->slug))->assertOk()->assertSee($newImage);
        $this->get(route('admin.masters.edit', $master))->assertOk()->assertSee($newImage)->assertSee('900.000');
        $this->put(route('admin.masters.update', $master), $this->masterInput($category))->assertSessionHasNoErrors();
        $this->assertSame($newImage, $master->fresh()->image);
    }

    public function test_used_master_cannot_be_deleted_and_unused_master_can_be_deleted_without_removing_shared_photos(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('event-masters/shared.jpg', 'synthetic');
        $master = EventMaster::factory()->create(['image' => 'storage/event-masters/shared.jpg']);
        $schedule = EventSchedule::factory()->for($master, 'master')->create(['image' => $master->image]);
        $reservation = Reservation::factory()->for($schedule, 'schedule')->create();
        $this->actingAs(User::factory()->admin()->create());
        $this->delete(route('admin.masters.destroy', $master), ['confirm' => 1])->assertSessionHasErrors('master');
        $this->assertModelExists($schedule);
        $this->assertModelExists($reservation);
        $unused = EventMaster::factory()->create(['image' => $master->image]);
        $this->delete(route('admin.masters.destroy', $unused), ['confirm' => 1])->assertSessionHasNoErrors();
        $this->assertModelMissing($unused);
        Storage::disk('public')->assertExists('event-masters/shared.jpg');
        $this->get(route('admin.masters.index'))->assertOk()->assertDontSee('Buat Jadwal')->assertSee('data-delete-blocked', false);
    }

    public function test_photo_storage_failure_preserves_the_old_master_and_costs(): void
    {
        $master = EventMaster::factory()->create();
        $category = EventCategory::factory()->create();
        $disk = \Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('putFileAs')->once()->andReturn(false);
        $disk->shouldReceive('delete')->once()->andReturn(true);
        Storage::shouldReceive('disk')->with('public')->andReturn($disk);

        $this->actingAs(User::factory()->admin()->create())->put(route('admin.masters.update', $master), [
            ...$this->masterInput($category), 'photo' => $this->photo(),
        ])->assertSessionHasErrors('photo');

        $this->assertSame('images/events/gala.jpg', $master->fresh()->image);
        $this->assertDatabaseCount('event_master_costs', 0);
    }

    public function test_valid_image_size_limit_and_unsafe_original_filename_are_handled_safely(): void
    {
        Storage::fake('public');
        $input = $this->masterInput();
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.masters.store'), [
            ...$input, 'photo' => $this->photo()->size(4097),
        ])->assertSessionHasErrors(['photo' => 'Ukuran foto maksimal 4 MB.']);
        $this->assertDatabaseCount('event_masters', 0);

        $this->post(route('admin.masters.store'), [...$input, 'photo' => $this->photo('photo.php')])->assertSessionHasErrors('photo');
        $this->assertDatabaseCount('event_masters', 0);
        $this->post(route('admin.masters.store'), [...$input, 'photo' => $this->photo('foto dengan spasi.png')])->assertSessionHasNoErrors();
        $master = EventMaster::sole();
        $this->assertMatchesRegularExpression('#^storage/event-masters/[a-zA-Z0-9]{40}\.png$#', $master->image);
        Storage::disk('public')->assertExists(substr($master->image, 8));
    }

    public function test_failed_database_write_rolls_back_the_master_and_cleans_only_the_new_upload(): void
    {
        Storage::fake('public');
        $master = EventMaster::factory()->create();
        $input = $this->masterInput();
        Exceptions::fake();
        Event::listen('eloquent.creating: '.EventMasterCost::class, fn () => throw new RuntimeException('synthetic cost failure'));
        try {
            $this->actingAs(User::factory()->admin()->create())->put(route('admin.masters.update', $master), [
                ...$input, 'photo' => $this->photo(),
            ])->assertServerError();
        } finally {
            Event::forget('eloquent.creating: '.EventMasterCost::class);
        }
        $this->assertSame('images/events/gala.jpg', $master->fresh()->image);
        $this->assertDatabaseCount('event_master_costs', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public static function invalidAmounts(): array
    {
        return [['-1'], ['1.5'], ['1,50'], ['1.00'], ['1.0000'], ['1000.000'], ['1e3'], ['1 000'],
            ['1000000000000'], [1.5], [true], [null], [['invalid']]];
    }

    #[DataProvider('invalidAmounts')]
    public function test_invalid_currency_is_rejected_without_creating_a_master(mixed $amount): void
    {
        $input = $this->masterInput();
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.masters.store'), [
            ...$input, 'costs' => [['name' => 'Biaya', 'amount' => $amount]],
        ])->assertSessionHasErrors('costs.0.amount');
        $this->assertDatabaseCount('event_masters', 0);
    }

    public function test_formatted_estimates_survive_validation_errors_and_category_text_cannot_replace_selection(): void
    {
        $input = $this->masterInput();
        $this->actingAs(User::factory()->admin()->create())->from(route('admin.masters.create'))
            ->post(route('admin.masters.store'), [...$input, 'title' => ''])->assertSessionHasErrors('title');
        $this->get(route('admin.masters.create'))->assertOk()->assertSee('value="2.400.000"', false)->assertSee('inputmode="numeric"', false);
        unset($input['event_category_id']);
        $this->post(route('admin.masters.store'), [...$input, 'category' => 'Budaya'])->assertSessionHasErrors('event_category_id');
    }

    public static function invalidPhotos(): array
    {
        return [['script.svg', 2, 'image/svg+xml'], ['script.php', 2, 'application/x-php'], ['large.jpg', 4097, 'image/jpeg']];
    }

    #[DataProvider('invalidPhotos')]
    public function test_invalid_photos_are_rejected(string $name, int $size, string $mime): void
    {
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.masters.store'), [
            ...$this->masterInput(), 'photo' => UploadedFile::fake()->create($name, $size, $mime),
        ])->assertSessionHasErrors('photo');
        $this->assertDatabaseCount('event_masters', 0);
    }

    public static function accountReferences(): array
    {
        return [['journal'], ['expense_account_id'], ['funding_account_id'], ['receipt_account_id'], ['advance_account_id'], ['revenue_account_id']];
    }

    #[DataProvider('accountReferences')]
    public function test_accounts_referenced_by_any_existing_accounting_relation_cannot_be_deleted(string $reference): void
    {
        $account = Account::factory()->create(['is_active' => false]);
        if ($reference === 'journal') {
            JournalLine::factory()->create(['account_id' => $account->id]);
        } elseif (in_array($reference, ['expense_account_id', 'funding_account_id'], true)) {
            EventExpense::factory()->create([$reference => $account->id]);
        } else {
            SocialEventAccountMapping::factory()->create([$reference => $account->id]);
        }
        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.accounts.destroy', $account), ['confirm' => 1])->assertSessionHasErrors('account');
        $this->assertModelExists($account);
        $this->get(route('admin.accounts.index'))->assertOk()->assertSee('aria-label="Nonaktif"', false)->assertSee($account->deletionReason());
    }

    public function test_unused_account_deletion_and_navigation_and_action_accessibility(): void
    {
        $account = Account::factory()->create();
        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('admin.accounts.index'))->assertOk()->assertSee('aria-label="Aktif"', false)
            ->assertSee('aria-label="Edit '.$account->code, false)->assertSee('data-confirm-title=', false);
        $this->delete(route('admin.accounts.destroy', $account), ['confirm' => 1])->assertSessionHasNoErrors();
        $this->assertModelMissing($account);
        $groups = AdminNavigation::groups();
        $this->assertSame(['kategori-acara', 'master-acara', 'master-paket', 'daftar-akun'], array_keys($groups['Master Data']));
        $this->assertSame('jadwal-acara', array_key_first($groups['Transaksi']));
        $this->get(route('admin.schedules.create'))->assertOk()->assertSee('Transaksi / Penjualan Ticket Acara');
    }

    public static function protectedEndpoints(): array
    {
        return [['GET', '/admin/kategori-acara'], ['GET', '/admin/kategori-acara/create'], ['POST', '/admin/kategori-acara'],
            ['GET', '/admin/kategori-acara/1/edit'], ['PUT', '/admin/kategori-acara/1'], ['DELETE', '/admin/kategori-acara/1'],
            ['DELETE', '/admin/master-acara/1'], ['DELETE', '/admin/daftar-akun/1']];
    }

    #[DataProvider('protectedEndpoints')]
    public function test_new_management_endpoints_require_an_admin(string $method, string $url): void
    {
        EventCategory::factory()->create();
        EventMaster::factory()->create();
        Account::factory()->create();
        $this->call($method, $url)->assertRedirectToRoute('admin.login');
        $this->actingAs(User::factory()->create())->call($method, $url)->assertForbidden();
    }
}
