<?php

namespace App\Jobs;

use App\Models\ReservationEmail;
use App\Support\ReservationMessaging;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendReservationConfirmation implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 45;

    public array $backoff = [30, 120, 300];

    public function __construct(public int $emailId) {}

    /**
     * Execute the job.
     */
    public function handle(ReservationMessaging $messaging): void
    {
        $messaging->sendConfirmation($this->emailId);
    }

    public function failed(?Throwable $exception): void
    {
        ReservationEmail::whereKey($this->emailId)->whereNull('sent_at')->update(['status' => 'failed', 'problem' => 'delivery_failed']);
        Log::warning('Reservation confirmation delivery failed.', ['reservation_email_id' => $this->emailId]);
    }
}
