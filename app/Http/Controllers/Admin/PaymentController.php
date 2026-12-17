<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\PaymentProblem;
use App\Http\Controllers\Controller;
use App\Models\EventSchedule;
use App\Models\PaymentAttempt;
use App\Support\AdminNavigation;
use App\Support\Payments;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'schedule_id' => ['nullable', 'integer', 'exists:event_schedules,id'],
            'from' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:9998-12-31'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:9998-12-31', Rule::when($request->filled('from'), ['after_or_equal:from'])],
            'status' => ['nullable', Rule::in(['uncertain', 'creating', 'pending', 'unknown', 'success', 'failed', 'expired', 'review'])],
        ], ['after_or_equal' => 'Tanggal transaksi akhir harus sama atau setelah tanggal awal; tanggal minimal 1 Januari 1900.']);
        $query = PaymentAttempt::with('reservation.schedule');
        if (! empty($filters['schedule_id'])) {
            $query->whereHas('reservation', fn (Builder $query) => $query->where('event_schedule_id', $filters['schedule_id']));
        }
        if (! empty($filters['from'])) {
            $query->where('created_at', '>=', CarbonImmutable::parse($filters['from'], 'Asia/Jakarta')->startOfDay()->setTimezone(config('app.timezone')));
        }
        if (! empty($filters['to'])) {
            $query->where('created_at', '<', CarbonImmutable::parse($filters['to'], 'Asia/Jakarta')->startOfDay()->addDay()->setTimezone(config('app.timezone')));
        }
        if (! empty($filters['status'])) {
            $filters['status'] = match ($filters['status']) {
                'creating', 'pending', 'unknown', 'review' => 'uncertain', 'expired' => 'failed', default => $filters['status'],
            };
            $query->forListingStatus($filters['status']);
        }

        return view('admin.payments.index', [
            'groups' => AdminNavigation::groups(), 'module' => 'pembayaran-midtrans',
            'attempts' => $query->latest('id')->paginate(15)->withQueryString(), 'filters' => $filters,
            'schedules' => EventSchedule::orderByDesc('date')->orderBy('id')->get(),
        ]);
    }

    public function check(Request $request, PaymentAttempt $payment, Payments $payments): RedirectResponse
    {
        $this->audit($request, $payment, 'verify', 'started');
        try {
            $verified = $payments->reconcile($payment);
            $message = PaymentAttempt::LIST_STATUSES[$verified->listingStatus()].'. '.($verified->problemLabel() ?? 'Status diperiksa melalui backend Midtrans.');
            $this->audit($request, $verified, 'verify', $verified->listingStatus());
        } catch (PaymentProblem $exception) {
            $message = $exception->getMessage();
            $this->audit($request, $payment->fresh(), 'verify', 'unconfirmed');
        }

        return back()->with('status', $message);
    }

    public function cancel(Request $request, PaymentAttempt $payment, Payments $payments): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Konfirmasikan pembatalan pembayaran terlebih dahulu.']);
        $this->audit($request, $payment, 'cancel', 'started');
        try {
            $verified = $payments->cancel($payment);
            $message = match ($verified->listingStatus()) {
                'success' => 'Pembayaran sudah berhasil. Pembatalan tidak diterapkan; pembayaran dan tiket tetap dipertahankan.',
                'failed' => 'Midtrans mengonfirmasi pembayaran ditutup tanpa berhasil. Kursi dilepas hanya jika tidak ada pembayaran terkait yang masih aktif atau berhasil.',
                default => $verified->problemLabel() ?? 'Status pembatalan belum pasti. Kursi tetap ditahan; periksa status kembali.',
            };
            $this->audit($request, $verified, 'cancel', $verified->listingStatus());
        } catch (PaymentProblem $exception) {
            $message = $exception->getMessage();
            $this->audit($request, $payment->fresh(), 'cancel', 'unconfirmed');
        }

        return back()->with('status', $message);
    }

    private function audit(Request $request, PaymentAttempt $payment, string $action, string $result): void
    {
        Log::info('Admin payment action.', ['admin_id' => $request->user()->id, 'payment_attempt_id' => $payment->id,
            'action' => $action, 'at' => now('Asia/Jakarta')->toIso8601String(), 'result' => $result,
            'provider_status' => $payment->provider_status, 'problem' => $payment->problem]);
    }
}
