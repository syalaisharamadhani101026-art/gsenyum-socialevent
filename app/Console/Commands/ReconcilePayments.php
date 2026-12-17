<?php

namespace App\Console\Commands;

use App\Exceptions\PaymentProblem;
use App\Models\PaymentAttempt;
use App\Support\Payments;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:reconcile-payments {--order= : Order ID tertentu, termasuk transaksi tertutup} {--limit=100 : Batas transaksi per proses}')]
#[Description('Verifikasi pembayaran Sandbox dan rekonsiliasi kursi melalui status resmi Midtrans')]
class ReconcilePayments extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(Payments $payments): int
    {
        $query = PaymentAttempt::query();
        if ($this->option('order')) {
            $query->where('order_id', $this->option('order'));
        } else {
            $query->whereNull('paid_at')->whereNull('closed_at');
        }
        $unresolved = 0;
        foreach ($query->oldest('verified_at')->orderBy('id')->limit(max(1, min(1000, (int) $this->option('limit'))))->get() as $attempt) {
            try {
                $result = $payments->reconcile($attempt);
                $this->line($result->order_id.' : '.$result->statusLabel());
                $unresolved += in_array($result->status, ['unknown', 'review', 'creating'], true) ? 1 : 0;
            } catch (PaymentProblem $exception) {
                $this->warn($attempt->order_id.' : '.$exception->getMessage());
                $unresolved++;
            }
        }
        if ($unresolved) {
            $this->warn($unresolved.' transaksi memerlukan pemeriksaan ulang. Kursi yang masih ditahan tidak dilepas.');
        }

        return $unresolved ? self::FAILURE : self::SUCCESS;
    }
}
