<?php

namespace App\Console\Commands;

use App\Models\ReservationEmail;
use App\Support\ReservationMessaging;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:dispatch-reservation-mail')]
#[Description('Antrekan konfirmasi baru yang tertunda atau terblokir konfigurasi; tanpa backfill pembayaran lama')]
class DispatchReservationMail extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(ReservationMessaging $messaging): int
    {
        ReservationEmail::whereIn('status', ['pending', 'blocked'])->whereNull('queued_at')
            ->orderBy('id')->chunkById(100, function ($emails) use ($messaging): void {
                foreach ($emails as $email) {
                    $messaging->queueConfirmation($email->id);
                }
            });
        $this->info('Pencatatan antrean email konfirmasi selesai.');

        return self::SUCCESS;
    }
}
