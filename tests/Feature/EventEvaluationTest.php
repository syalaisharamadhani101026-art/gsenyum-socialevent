<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Models\Reservation;
use App\Models\ReservationTicket;
use App\Models\SocialEventAccountMapping;
use App\Models\User;
use App\Support\EventCompletion;
use App\Support\EventEvaluation;
use App\Support\ExpensePosting;
use App\Support\RevenuePosting;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EventEvaluationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function fixture(): array
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-08 10:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        SocialEventAccountMapping::factory()->create(['updated_by' => $admin->id]);

        return ['admin' => $admin,
            'schedule' => EventSchedule::factory()->published()->create([
                'date' => '2026-10-05', 'start_time' => '13:00', 'end_time' => '15:00', 'capacity' => 10,
            ]),
            'direct' => Account::factory()->create(), 'bank' => Account::factory()->bank()->create()];
    }

    private function paidTickets(EventSchedule $schedule, int $quantity, string $environment = 'production'): Reservation
    {
        $paidAt = $schedule->date->subDay()->setTime(10, 0);
        $total = $quantity * 100000;
        $reservation = Reservation::factory()->for($schedule, 'schedule')->create([
            'status' => 'confirmed', 'paid_at' => $paidAt, 'quantity' => $quantity,
            'unit_price' => 100000, 'total' => $total,
        ]);
        for ($position = 1; $position <= $quantity; $position++) {
            ReservationTicket::factory()->for($reservation)->create([
                'position' => $position, 'code' => 'GS-'.str_pad((string) $reservation->id, 6, '0', STR_PAD_LEFT)
                    .str_pad((string) $position, 6, '0', STR_PAD_LEFT),
            ]);
        }
        $payment = PaymentAttempt::factory()->for($reservation)->operationalVerified()->create([
            'environment' => $environment, 'amount' => $total, 'paid_at' => $paidAt, 'effective_paid_at' => $paidAt,
        ]);
        app(RevenuePosting::class)->process($payment);

        return $reservation;
    }

    private function complete(array $context, EventSchedule $schedule): void
    {
        app(EventCompletion::class)->confirm($schedule, $schedule->date->format('Y-m-d'), $context['admin']->id);
    }

    private function expense(array $context, EventSchedule $schedule, int $amount, bool $post = true, string $paidOn = '2026-10-05'): void
    {
        $expense = app(ExpensePosting::class)->saveDraft([
            'event_schedule_id' => $schedule->id, 'description' => 'Biaya acara yang sudah dibayar',
            'paid_on' => $paidOn, 'amount' => $amount,
            'expense_account_id' => $context['direct']->id, 'funding_account_id' => $context['bank']->id,
        ], $context['admin']->id);
        if ($post) {
            app(ExpensePosting::class)->post($expense, $context['admin']->id);
        }
    }

    private function confirmUrl(EventSchedule $schedule): string
    {
        return route('admin.schedules.finance-review.confirm', $schedule);
    }

    public function test_only_admin_can_confirm_or_reopen_and_get_does_not_write(): void
    {
        $context = $this->fixture();
        $schedule = $context['schedule'];
        $this->paidTickets($schedule, 7);
        $this->complete($context, $schedule);
        $this->expense($context, $schedule, 300000);
        $before = DB::table('event_finance_reviews')->count();
        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-31']))->assertOk();
        $this->get(route('admin.schedules.show', $schedule))->assertOk()->assertSee('Evaluasi Acara');
        $this->assertSame($before, DB::table('event_finance_reviews')->count());

        auth()->logout();
        $this->post($this->confirmUrl($schedule), ['confirm' => '1', 'note' => 'Data sudah diperiksa lengkap.'])
            ->assertRedirectToRoute('admin.login');
        $this->actingAs(User::factory()->create())
            ->post($this->confirmUrl($schedule), ['confirm' => '1', 'note' => 'Data sudah diperiksa lengkap.'])
            ->assertForbidden();
        $this->post(route('admin.schedules.finance-review.reopen', $schedule), ['reason' => 'Perlu perbaikan data biaya.'])->assertForbidden();
        $this->assertSame($before, DB::table('event_finance_reviews')->count());
    }

    public function test_review_requires_completion_and_explicit_explanation_when_there_is_no_expense(): void
    {
        $context = $this->fixture();
        $schedule = $context['schedule'];
        $this->paidTickets($schedule, 7);
        $this->post($this->confirmUrl($schedule), ['confirm' => '1', 'note' => 'Pendapatan dan biaya sudah diperiksa.'])
            ->assertSessionHasErrors('review');
        $this->complete($context, $schedule);
        $this->post($this->confirmUrl($schedule), ['confirm' => '1', 'note' => 'Pendapatan dan biaya sudah diperiksa.'])
            ->assertSessionHasErrors('no_expense_reason');
        $journals = DB::table('journal_entries')->count();
        $this->post($this->confirmUrl($schedule), ['confirm' => '1', 'note' => 'Pendapatan dan biaya sudah diperiksa.',
            'no_expense_reason' => 'Acara ini tidak memerlukan biaya tambahan hotel.'])->assertRedirect();
        $this->assertSame($journals, DB::table('journal_entries')->count());
        $this->assertDatabaseHas('event_finance_reviews', ['event_schedule_id' => $schedule->id,
            'reviewed_by' => $context['admin']->id, 'action' => 'confirmed', 'rule_version' => EventEvaluation::RULE_VERSION]);
        $this->assertSame('Layak dipertimbangkan untuk diulang', app(EventEvaluation::class)->forSchedule($schedule->fresh())['result']);
    }

    public function test_draft_and_unfinished_accounting_block_confirmation(): void
    {
        $context = $this->fixture();
        $schedule = $context['schedule'];
        $reservation = $this->paidTickets($schedule, 7);
        $this->complete($context, $schedule);
        $this->expense($context, $schedule, 100000, post: false);
        $this->post($this->confirmUrl($schedule), ['confirm' => '1', 'note' => 'Pendapatan dan biaya sudah diperiksa.'])
            ->assertSessionHasErrors('review');
        $expense = $schedule->expenses()->firstOrFail();
        app(ExpensePosting::class)->post($expense, $context['admin']->id);
        $reservation->payments()->firstOrFail()->forceFill(['revenue_status' => 'review'])->save();
        $this->post($this->confirmUrl($schedule), ['confirm' => '1', 'note' => 'Pendapatan dan biaya sudah diperiksa.'])
            ->assertSessionHasErrors('review');
        $this->assertDatabaseCount('event_finance_reviews', 0);
    }

    public function test_review_history_reopening_and_fingerprint_invalidation_keep_prior_audit(): void
    {
        $context = $this->fixture();
        $schedule = $context['schedule'];
        $reservation = $this->paidTickets($schedule, 7);
        $this->complete($context, $schedule);
        $this->expense($context, $schedule, 300000);
        $this->post($this->confirmUrl($schedule), ['confirm' => '1', 'note' => 'Seluruh jurnal dan biaya telah diperiksa.'])->assertRedirect();
        $evaluation = app(EventEvaluation::class);
        $this->assertSame('Sudah ditinjau', $evaluation->forSchedule($schedule->fresh())['review_status']);
        $reservation->tickets()->firstOrFail()->forceFill(['checked_in_at' => now()])->save();
        $this->assertSame('Sudah ditinjau', $evaluation->forSchedule($schedule->fresh())['review_status']);
        $this->expense($context, $schedule, 100000, post: false);
        $stale = $evaluation->forSchedule($schedule->fresh());
        $this->assertSame('Perlu ditinjau kembali', $stale['review_status']);
        $this->assertSame('Data belum cukup untuk penilaian akhir', $stale['result']);
        $this->assertDatabaseCount('event_finance_reviews', 1);
        $this->post($this->confirmUrl($schedule), ['confirm' => '1', 'note' => 'Perubahan biaya sudah diperiksa.'])
            ->assertSessionHasErrors('review');
        $this->post(route('admin.schedules.finance-review.reopen', $schedule), ['reason' => 'Biaya tambahan memerlukan pemeriksaan ulang.'])->assertRedirect();
        $this->assertDatabaseHas('event_finance_reviews', ['event_schedule_id' => $schedule->id, 'action' => 'reopened',
            'reviewed_by' => $context['admin']->id]);
        app(ExpensePosting::class)->post($schedule->expenses()->where('status', 'draft')->firstOrFail(), $context['admin']->id);
        $this->post($this->confirmUrl($schedule), ['confirm' => '1', 'note' => 'Jurnal tambahan sudah ditinjau lengkap.'])->assertRedirect();
        $this->assertDatabaseCount('event_finance_reviews', 3);
        $this->assertSame('Sudah ditinjau', $evaluation->forSchedule($schedule->fresh())['review_status']);
        $this->assertSame('Layak dipertimbangkan untuk diulang', $evaluation->forSchedule($schedule->fresh())['result']);
        $journal = $schedule->expenses()->where('status', 'posted')->firstOrFail()->journal;
        $journal->lines()->where('debit', '>', 0)->update(['account_group' => 'unmapped']);
        $this->assertSame('Perlu ditinjau kembali', $evaluation->forSchedule($schedule->fresh())['review_status']);
    }

    public function test_exact_occupancy_threshold_and_zero_profit_are_evaluated_without_display_rounding(): void
    {
        $context = $this->fixture();
        foreach ([7 => 'Layak dipertimbangkan untuk diulang', 6 => 'Perlu ditinjau', 8 => 'Layak dipertimbangkan untuk diulang'] as $quantity => $expected) {
            $schedule = EventSchedule::factory()->published()->create([
                'date' => '2026-10-06', 'capacity' => 10,
            ]);
            $this->paidTickets($schedule, $quantity);
            $this->complete($context, $schedule);
            $this->expense($context, $schedule, 100000);
            $this->post($this->confirmUrl($schedule), ['confirm' => '1', 'note' => 'Sumber keuangan telah diperiksa lengkap.'])->assertRedirect();
            $this->assertSame($expected, app(EventEvaluation::class)->forSchedule($schedule->fresh())['result']);
        }
        $zero = $context['schedule'];
        $this->paidTickets($zero, 7);
        $this->complete($context, $zero);
        $this->expense($context, $zero, 700000);
        $this->post($this->confirmUrl($zero), ['confirm' => '1', 'note' => 'Biaya sama dengan pendapatan tercatat.'])->assertRedirect();
        $this->assertSame('Perlu ditinjau', app(EventEvaluation::class)->forSchedule($zero->fresh())['result']);
        $negative = EventSchedule::factory()->published()->create(['date' => '2026-10-08', 'capacity' => 10]);
        $this->paidTickets($negative, 7);
        $this->complete($context, $negative);
        $this->expense($context, $negative, 800000);
        $this->post($this->confirmUrl($negative), ['confirm' => '1', 'note' => 'Kerugian acara sudah ditinjau lengkap.'])->assertRedirect();
        $this->assertSame('Perlu ditinjau', app(EventEvaluation::class)->forSchedule($negative->fresh())['result']);
    }

    public function test_attendance_target_is_supporting_information_not_a_veto(): void
    {
        $context = $this->fixture();
        $schedule = $context['schedule'];
        $reservation = $this->paidTickets($schedule, 7);
        $this->complete($context, $schedule);
        $this->expense($context, $schedule, 100000);
        $this->post($this->confirmUrl($schedule), ['confirm' => '1', 'note' => 'Data pendapatan dan biaya telah diperiksa.'])->assertRedirect();
        $assessment = app(EventEvaluation::class)->forSchedule($schedule->fresh());
        $this->assertSame('Layak dipertimbangkan untuk diulang', $assessment['result']);
        $this->assertStringContainsString('di bawah target pendukung 80%', implode(' ', $assessment['reasons']));
        $this->assertSame(0, $assessment['attendance']);

        $other = EventSchedule::factory()->published()->create(['date' => '2026-10-07', 'capacity' => 5]);
        $otherReservation = $this->paidTickets($other, 5);
        $this->complete($context, $other);
        $this->expense($context, $other, 100000);
        $this->post($this->confirmUrl($other), ['confirm' => '1', 'note' => 'Data pendapatan dan biaya telah diperiksa.'])->assertRedirect();
        foreach ($otherReservation->tickets()->take(4)->get() as $ticket) {
            $ticket->forceFill(['checked_in_at' => now()])->save();
        }
        $this->assertSame(80.0, app(EventEvaluation::class)->forSchedule($other->fresh())['attendance']);
        $this->assertStringContainsString('memenuhi target pendukung 80%',
            implode(' ', app(EventEvaluation::class)->forSchedule($other->fresh())['reasons']));
        $otherReservation->tickets()->whereNull('checked_in_at')->firstOrFail()->forceFill(['checked_in_at' => now()])->save();
        $this->assertSame(100, app(EventEvaluation::class)->forSchedule($other->fresh())['attendance']);
        $this->assertSame('Sudah ditinjau', app(EventEvaluation::class)->forSchedule($other->fresh())['review_status']);
    }

    public function test_sandbox_tickets_remain_demo_statistics_without_operational_recommendation(): void
    {
        $context = $this->fixture();
        $schedule = $context['schedule'];
        $this->paidTickets($schedule, 7, 'sandbox');
        $this->complete($context, $schedule);
        $this->post($this->confirmUrl($schedule), ['confirm' => '1', 'note' => 'Belum ada transaksi operasional untuk acara ini.',
            'no_expense_reason' => 'Tidak ada biaya operasional tercatat.'])->assertRedirect();
        $assessment = app(EventEvaluation::class)->forSchedule($schedule->fresh());
        $this->assertSame(0, $assessment['sold']);
        $this->assertSame(0, $assessment['finance']['revenue']);
        $this->assertSame('Data belum cukup untuk penilaian akhir', $assessment['result']);
        $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-31']))->assertOk()
            ->assertSee('Statistik demo: 7 tiket sah')->assertSee('termasuk 7 Sandbox');
    }

    public function test_per_schedule_evaluation_uses_full_journal_history_when_dashboard_period_is_shorter(): void
    {
        $context = $this->fixture();
        $schedule = $context['schedule'];
        $this->paidTickets($schedule, 7);
        $this->complete($context, $schedule);
        $this->expense($context, $schedule, 100000, paidOn: '2026-11-02');
        $this->post($this->confirmUrl($schedule), ['confirm' => '1', 'note' => 'Jurnal lintas bulan sudah ditinjau lengkap.'])->assertRedirect();

        $response = $this->get(route('admin.dashboard', ['from' => '2026-10-01', 'to' => '2026-10-31']))->assertOk();
        $metric = $response->viewData('dss')['eventMetrics']->items()[0];
        $this->assertSame(0, $response->viewData('financials')['expenses']);
        $this->assertSame(100000, $metric['evaluation']['finance']['expenses']);
        $this->assertSame(600000, $metric['evaluation']['profit']);
        $this->assertSame('Layak dipertimbangkan untuk diulang', $metric['evaluation']['result']);
    }

    public function test_multiple_payment_attempts_do_not_duplicate_operational_tickets(): void
    {
        $context = $this->fixture();
        $reservation = $this->paidTickets($context['schedule'], 7);
        PaymentAttempt::factory()->for($reservation)->operationalVerified()->create(['amount' => $reservation->total]);
        $metrics = app(EventEvaluation::class)->operationalTickets([$context['schedule']->id]);

        $this->assertSame(7, $metrics[$context['schedule']->id]['sold']);
    }

    public function test_future_ongoing_and_finished_unconfirmed_schedules_remain_temporary(): void
    {
        $context = $this->fixture();
        $evaluation = app(EventEvaluation::class);
        $future = EventSchedule::factory()->published()->create(['date' => '2026-11-09', 'start_time' => '09:00', 'end_time' => '11:00']);
        $ongoing = EventSchedule::factory()->published()->create(['date' => '2026-11-08', 'start_time' => '09:00', 'end_time' => '11:00']);
        foreach ([$future, $ongoing, $context['schedule']] as $schedule) {
            $this->assertSame('Evaluasi sementara', $evaluation->forSchedule($schedule)['result']);
            $this->post($this->confirmUrl($schedule), ['confirm' => '1', 'note' => 'Sumber keuangan sudah diperiksa.'])
                ->assertSessionHasErrors('review');
        }
    }

    public function test_schedule_changes_invalidate_review_without_changing_history_or_checkin(): void
    {
        $context = $this->fixture();
        $schedule = $context['schedule'];
        $this->paidTickets($schedule, 7);
        $this->complete($context, $schedule);
        $this->expense($context, $schedule, 200000);
        $this->post($this->confirmUrl($schedule), ['confirm' => '1', 'note' => 'Semua sumber keuangan sudah diperiksa.'])->assertRedirect();
        $this->assertSame('Sudah ditinjau', app(EventEvaluation::class)->forSchedule($schedule->fresh())['review_status']);

        $schedule->forceFill(['capacity' => 12])->save();
        $assessment = app(EventEvaluation::class)->forSchedule($schedule->fresh());
        $this->assertSame('Perlu ditinjau kembali', $assessment['review_status']);
        $this->assertSame('Data belum cukup untuk penilaian akhir', $assessment['result']);
        $this->assertDatabaseCount('event_finance_reviews', 1);
    }

    public function test_unmapped_expense_cannot_be_confirmed_as_complete(): void
    {
        $context = $this->fixture();
        $schedule = $context['schedule'];
        $this->paidTickets($schedule, 7);
        $this->complete($context, $schedule);
        $this->expense($context, $schedule, 200000);
        $schedule->expenses()->firstOrFail()->journal->lines()->where('debit', '>', 0)->update(['account_group' => 'unmapped']);

        $this->post($this->confirmUrl($schedule), ['confirm' => '1', 'note' => 'Semua sumber keuangan sudah diperiksa.'])
            ->assertSessionHasErrors('review');
        $this->assertSame('Data belum cukup untuk penilaian akhir', app(EventEvaluation::class)->forSchedule($schedule->fresh())['result']);
        $this->assertDatabaseCount('event_finance_reviews', 0);
    }
}
