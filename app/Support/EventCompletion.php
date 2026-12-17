<?php

namespace App\Support;

use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class EventCompletion
{
    public function __construct(private RevenuePosting $posting) {}

    public function confirm(EventSchedule $schedule, string $occurredOn, int $adminId): EventSchedule
    {
        Validator::make(['occurred_on' => $occurredOn], ['occurred_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:'.now('Asia/Jakarta')->format('Y-m-d')]])->validate();
        $completed = DB::transaction(function () use ($schedule, $occurredOn, $adminId): EventSchedule {
            $locked = EventSchedule::whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            if ($locked->completed_at) {
                if ($locked->occurred_on->format('Y-m-d') !== $occurredOn) {
                    throw ValidationException::withMessages(['occurred_on' => 'Acara sudah dikonfirmasi dengan tanggal lain. Konfirmasi lama tidak dapat ditimpa.']);
                }

                return $locked;
            }
            if (! $locked->readyToComplete() || CarbonImmutable::parse($occurredOn.' '.$locked->end_time, 'Asia/Jakarta')->isFuture()) {
                throw ValidationException::withMessages(['completion' => 'Acara belum siap dikonfirmasi. Jadwal harus Tayang/Ditutup dan waktu selesai dalam WIB sudah tercapai.']);
            }
            $locked->forceFill(['occurred_on' => $occurredOn, 'completed_at' => now('Asia/Jakarta'), 'completed_by' => $adminId,
                'status' => EventSchedule::CLOSED])->save();
            PaymentAttempt::whereHas('reservation', fn ($query) => $query->where('event_schedule_id', $locked->id))
                ->whereNotNull('paid_at')->where('environment', 'production')->where('advance_status', '!=', 'legacy')
                ->where('revenue_status', '!=', 'posted')->update(['revenue_status' => 'pending', 'revenue_problem' => null]);

            return $locked;
        }, 3);
        PaymentAttempt::whereHas('reservation', fn ($query) => $query->where('event_schedule_id', $completed->id))
            ->whereNotNull('paid_at')->orderBy('id')->chunkById(100, function ($payments) use ($adminId): void {
                foreach ($payments as $payment) {
                    $this->posting->process($payment, $adminId);
                }
            });

        return $completed->fresh();
    }
}
