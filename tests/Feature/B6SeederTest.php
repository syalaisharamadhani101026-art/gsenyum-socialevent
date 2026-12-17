<?php

namespace Tests\Feature;

use App\Models\BanquetInquiry;
use App\Models\JournalEntry;
use App\Models\PaymentAttempt;
use App\Models\User;
use App\Support\AccountingReports;
use Database\Seeders\B6BanquetDemoSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class B6SeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_dry_run_does_not_write_and_apply_is_repeatable_with_manifest(): void
    {
        Http::preventStrayRequests();
        Mail::fake();
        Queue::fake();
        $this->assertSame(0, Artisan::call('demo:b6-seed', ['--dry-run' => true]));
        $this->assertSame(0, BanquetInquiry::count());
        $this->assertSame(0, User::where('email', 'b6.owner@example.test')->count());
        $this->assertSame(0, Artisan::call('demo:b6-seed', ['--apply' => true]));
        $this->assertSame(6, BanquetInquiry::where('code', 'like', B6BanquetDemoSeeder::PREFIX.'%')->count());
        $this->assertSame(1, User::where('email', 'b6.owner@example.test')->whereNotNull('email_verified_at')->count());
        $first = BanquetInquiry::where('code', B6BanquetDemoSeeder::PREFIX.'-01')->firstOrFail();
        $deal = BanquetInquiry::where('code', B6BanquetDemoSeeder::PREFIX.'-04')->firstOrFail();
        $this->assertSame('new', $first->status);
        $this->assertSame('deal', $deal->status);
        $this->assertSame(3, $deal->actions()->count());
        $this->assertSame('2026-12-04', $deal->created_at->format('Y-m-d'));
        $this->assertTrue($deal->actions->last()->created_at->greaterThan($deal->created_at));
        $this->assertSame('2027-01-18', $deal->event_date->format('Y-m-d'));
        $this->assertSame(0, Artisan::call('demo:b6-seed', ['--apply' => true]));
        $plan = app(B6BanquetDemoSeeder::class)->plan();
        $this->assertSame(6, $plan['existing']);
        $this->assertSame(0, $plan['create']);
        $this->assertSame([], $plan['conflicts']);
        $this->assertSame(6, BanquetInquiry::count());
        $this->assertSame(0, JournalEntry::count());
        $this->assertSame(0, PaymentAttempt::count());
        $this->assertSame(0, app(AccountingReports::class)->dashboard(['from' => '2026-12-01', 'to' => '2026-12-14'])['revenue']);
        Mail::assertNothingSent();
        Queue::assertNothingPushed();
        Http::assertNothingSent();
    }

    public function test_manual_fixture_edit_is_reported_without_overwriting_or_partial_apply(): void
    {
        $this->assertSame(0, Artisan::call('demo:b6-seed', ['--apply' => true]));
        $inquiry = BanquetInquiry::where('code', B6BanquetDemoSeeder::PREFIX.'-03')->firstOrFail();
        $inquiry->update(['notes' => 'Diubah manual']);
        $before = BanquetInquiry::count();
        $this->assertSame(1, Artisan::call('demo:b6-seed', ['--apply' => true]));
        $this->assertSame($before, BanquetInquiry::count());
        $this->assertSame('Diubah manual', $inquiry->fresh()->notes);
    }

    public function test_guard_rejects_main_database_before_any_query_or_write(): void
    {
        config(['database.default' => 'mysql', 'database.connections.mysql.database' => 'senyumin']);
        $this->assertSame(1, Artisan::call('demo:b6-seed', ['--apply' => true]));
    }
}
