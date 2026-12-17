<?php

namespace Tests\Feature;

use App\Models\BanquetInquiry;
use App\Models\BanquetPackage;
use App\Models\JournalEntry;
use App\Models\PaymentAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BanquetB6Test extends TestCase
{
    use LazilyRefreshDatabase;

    /** @return array<string, mixed> */
    private function inquiryData(string $slug = 'wedding', int $pax = 50): array
    {
        $this->get(route('packages.index'))->assertOk();

        return [
            'form_token' => session('banquet_form_token'), 'package_type' => $slug,
            'package_name' => 'Harga palsu', 'estimated_cost' => 1,
            'venue_name' => BanquetPackage::where('slug', $slug)->firstOrFail()->venues[0],
            'event_date' => '2027-01-20', 'pax' => $pax,
            'contact_name' => 'Pemohon Uji', 'contact_email' => 'buyer@example.test',
            'contact_whatsapp' => '081234567890', 'notes' => 'Kebutuhan pengujian',
        ];
    }

    public function test_catalog_form_and_chatbot_use_one_active_package_source_and_server_snapshot(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 14)->setTime(10, 0));
        Http::preventStrayRequests();
        config(['event_help.api_key' => null]);
        $package = BanquetPackage::where('slug', 'wedding')->firstOrFail();
        $package->update(['price_per_pax' => 300000, 'min_pax' => 55, 'name' => 'Wedding Uji']);
        $this->get(route('packages.index'))->assertOk()->assertSee('Wedding Uji')->assertSee('300.000');
        $data = $this->inquiryData('wedding', 55);
        $this->post(route('packages.inquiry'), $data)->assertRedirect();
        $inquiry = BanquetInquiry::where('contact_email', 'buyer@example.test')->firstOrFail();
        $this->assertSame('Wedding Uji', $inquiry->package_name);
        $this->assertSame(300000, $inquiry->package_rate);
        $this->assertSame(55, $inquiry->package_min_pax);
        $this->assertSame(16500000, $inquiry->estimated_cost);
        $this->assertSame($package->highlights, $inquiry->package_highlights);
        $this->postJson(route('event-help'), ['message' => 'berapa harga paket wedding?'])
            ->assertOk()->assertSee('300.000')->assertSee('Wedding Uji');
        BanquetPackage::create([
            'slug' => 'uji-baru', 'name' => 'Paket Kenanga', 'category' => 'Pertemuan',
            'price_per_pax' => 175000, 'min_pax' => 15, 'image' => 'images/events/dining.jpg',
            'description' => 'Paket sintetis', 'venues' => ['Ruang Kenanga'], 'highlights' => ['Konsumsi'],
            'is_active' => true,
        ]);
        $this->postJson(route('event-help'), ['message' => 'berapa harga Paket Kenanga?'])
            ->assertOk()->assertSee('175.000')->assertSee('Paket Kenanga')->assertDontSee('300.000');
        Http::assertNothingSent();
        $package->update(['price_per_pax' => 350000, 'name' => 'Wedding Baru']);
        $this->assertSame('Wedding Uji', $inquiry->fresh()->package_name);
        $this->assertSame(16500000, $inquiry->fresh()->estimated_cost);
    }

    public function test_inactive_unknown_venue_and_below_minimum_are_rejected(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 14)->setTime(10, 0));
        $data = $this->inquiryData();
        $this->post(route('packages.inquiry'), $data + [])->assertRedirect();
        $this->assertSame(1, BanquetInquiry::count());
        $package = BanquetPackage::where('slug', 'wedding')->firstOrFail();
        $package->update(['is_active' => false]);
        $this->get(route('packages.index'))->assertViewHas('packages',
            fn (array $packages): bool => ! in_array('wedding', array_column($packages, 'id'), true));
        $this->post(route('packages.inquiry'), $data)->assertSessionHasErrors('package_type');
        $package->update(['is_active' => true]);
        $data = $this->inquiryData('wedding', 49);
        $this->post(route('packages.inquiry'), $data)->assertSessionHasErrors('pax');
        $data = $this->inquiryData();
        $data['venue_name'] = 'Ruang Tidak Ada';
        $this->post(route('packages.inquiry'), $data)->assertSessionHasErrors('venue_name');
        $this->assertSame(1, BanquetInquiry::count());
    }

    public function test_repeated_submission_does_not_create_second_inquiry(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 14)->setTime(10, 0));
        $data = $this->inquiryData();
        $this->post(route('packages.inquiry'), $data)->assertRedirect();
        $this->post(route('packages.inquiry'), $data)->assertSessionHasErrors('form_token');
        $this->assertSame(1, BanquetInquiry::count());
    }

    public function test_admin_package_crud_status_and_inquiry_transition_keep_history_without_side_effects(): void
    {
        Mail::fake();
        Queue::fake();
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('admin.packages.master.index'))->assertOk()->assertSee('Master Paket Banquet');
        $this->post(route('admin.packages.master.store'), [
            'slug' => 'uji-b6', 'name' => 'Paket Uji', 'category' => 'Uji',
            'price_per_pax' => 200000, 'min_pax' => 20,
            'description' => 'Paket pengujian B6.', 'venues_text' => "Ruang Mawar\nRuang Melati",
            'highlights_text' => "Kopi\nTeh", 'image' => 'images/events/dining.jpg',
        ])->assertRedirect();
        $package = BanquetPackage::where('slug', 'uji-b6')->firstOrFail();
        $this->assertSame(['Ruang Mawar', 'Ruang Melati'], $package->venues);
        $this->get(route('admin.packages.master.show', $package))->assertOk()->assertSee('Paket Uji');
        $this->put(route('admin.packages.master.update', $package), [
            'name' => 'Paket Uji Baru', 'category' => 'Uji', 'price_per_pax' => 250000,
            'min_pax' => 25, 'description' => 'Deskripsi baru.',
            'venues_text' => 'Ruang Mawar', 'highlights_text' => 'Teh', 'image' => '',
        ])->assertRedirect();
        $this->patch(route('admin.packages.master.status', $package))->assertRedirect();
        $this->assertFalse($package->fresh()->is_active);

        $inquiry = BanquetInquiry::create([
            'code' => 'INQ-B6-TEST', 'package_type' => 'wedding', 'package_name' => 'Snapshot Wedding',
            'venue_name' => 'Ballroom', 'event_date' => '2027-01-20', 'pax' => 50,
            'estimated_cost' => 11250000, 'contact_name' => 'Pemohon', 'contact_email' => 'buyer@example.test',
            'contact_whatsapp' => '081234567890', 'status' => 'new',
        ]);
        $this->post(route('admin.packages.inquiries.status', $inquiry), ['status' => 'deal'])
            ->assertSessionHasErrors('status');
        $this->post(route('admin.packages.inquiries.status', $inquiry), [
            'status' => 'contacted', 'internal_note' => 'Hanya admin melihat ini',
            'customer_message' => 'Permintaan sedang diproses.',
        ])->assertRedirect();
        $this->assertSame('contacted', $inquiry->fresh()->status);
        $this->assertSame(1, $inquiry->actions()->count());
        $this->post(route('admin.packages.inquiries.status', $inquiry), [
            'status' => 'contacted', 'internal_note' => 'Hanya admin melihat ini',
            'customer_message' => 'Permintaan sedang diproses.',
        ])->assertRedirect();
        $this->assertSame(1, $inquiry->actions()->count());
        $this->post(route('admin.packages.inquiries.status', $inquiry), ['status' => 'offer'])->assertRedirect();
        $this->post(route('admin.packages.inquiries.status', $inquiry), ['status' => 'deal'])->assertRedirect();
        $this->assertSame('deal', $inquiry->fresh()->status);
        $this->assertSame(3, $inquiry->actions()->count());
        $this->assertSame('Snapshot Wedding', $inquiry->fresh()->package_name);
        $this->assertSame(0, JournalEntry::count());
        $this->assertSame(0, PaymentAttempt::count());
        Mail::assertNothingSent();
        Queue::assertNothingPushed();
        Http::assertNothingSent();
    }

    public function test_verified_owner_sees_only_public_followup_and_other_account_cannot_guess_id(): void
    {
        $inquiry = BanquetInquiry::create([
            'code' => 'INQ-B6-OWNER', 'package_type' => 'wedding', 'package_name' => 'Wedding',
            'venue_name' => 'Ballroom', 'event_date' => '2027-01-20', 'pax' => 50,
            'estimated_cost' => 11250000, 'contact_name' => 'Pemohon', 'contact_email' => ' BUYER@EXAMPLE.TEST ',
            'contact_whatsapp' => '081234567890', 'status' => 'contacted',
        ]);
        $admin = User::factory()->admin()->create();
        $inquiry->actions()->create(['user_id' => $admin->id, 'from_status' => 'new', 'to_status' => 'contacted',
            'internal_note' => 'Rahasia internal uji', 'customer_message' => 'Tim hotel sedang meninjau permintaan.']);
        $owner = User::factory()->create(['email' => 'buyer@example.test']);
        $this->actingAs($owner)->get(route('customer.inquiries.show', $inquiry))
            ->assertOk()->assertSee('Tim hotel sedang meninjau permintaan.')->assertDontSee('Rahasia internal uji');
        $this->actingAs(User::factory()->create(['email' => 'other@example.test']))
            ->get(route('customer.inquiries.show', $inquiry))->assertNotFound();
        $owner->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($owner)
            ->get(route('customer.inquiries.show', $inquiry))->assertRedirectToRoute('verification.notice');
    }

    public function test_legacy_inquiry_keeps_old_status_without_invented_package_snapshot_or_action_history(): void
    {
        $inquiry = BanquetInquiry::create([
            'code' => 'INQ-LEGACY-B6', 'package_type' => 'wedding', 'package_name' => 'Nama Paket Lama',
            'venue_name' => 'Ballroom', 'event_date' => '2027-01-20', 'pax' => 50,
            'estimated_cost' => 11250000, 'contact_name' => 'Pemohon Lama', 'contact_email' => 'lama@example.test',
            'contact_whatsapp' => '081234567890', 'status' => 'contacted',
        ]);

        $this->assertSame('Diproses', $inquiry->statusLabel());
        $this->assertNull($inquiry->package_rate);
        $this->assertNull($inquiry->package_min_pax);
        $this->assertSame(0, $inquiry->actions()->count());
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.packages.inquiries.show', $inquiry))
            ->assertOk()->assertSee('Nama Paket Lama')->assertSee('Diproses');
    }
}
