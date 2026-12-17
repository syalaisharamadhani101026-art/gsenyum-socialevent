<?php

namespace App\Jobs;

use App\Models\ReservationRecovery;
use App\Support\ReservationRecoveryAccess;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendReservationRecovery implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 45;

    public array $backoff = [30, 120, 300];

    public function __construct(public int $recoveryId, #[\SensitiveParameter] public string $email, #[\SensitiveParameter] public string $token) {}

    /**
     * Execute the job.
     */
    public function handle(ReservationRecoveryAccess $recovery): void
    {
        $recovery->send($this->recoveryId, $this->email, $this->token);
    }

    public function failed(?Throwable $exception): void
    {
        ReservationRecovery::whereKey($this->recoveryId)->whereNull('sent_at')->update(['problem' => 'delivery_failed']);
        Log::warning('Reservation recovery delivery failed.', ['recovery_id' => $this->recoveryId]);
    }
}
