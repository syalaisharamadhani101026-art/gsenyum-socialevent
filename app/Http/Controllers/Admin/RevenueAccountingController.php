<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\PaymentAttempt;
use App\Models\SocialEventAccountMapping;
use App\Support\AdminNavigation;
use App\Support\RevenuePosting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RevenueAccountingController extends Controller
{
    public const ACCOUNT_GROUPS = ['receipt_account_id' => Account::MIDTRANS_CLEARING, 'advance_account_id' => Account::CUSTOMER_ADVANCE, 'revenue_account_id' => Account::EVENT_REVENUE];

    public function edit(): View
    {
        return view('admin.accounts.revenue-mapping', ['groups' => AdminNavigation::groups(), 'module' => 'daftar-akun',
            'mapping' => SocialEventAccountMapping::find(1),
            'payments' => PaymentAttempt::with(['reservation', 'journals'])->whereNotNull('paid_at')->latest('id')->paginate(15)->withQueryString(),
            'accounts' => Account::whereIn('group', array_values(self::ACCOUNT_GROUPS))->orderBy('code')->get()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(array_fill_keys(array_keys(self::ACCOUNT_GROUPS), ['required', 'integer', 'exists:accounts,id']));
        DB::transaction(function () use ($request, $data): void {
            $mapping = SocialEventAccountMapping::whereKey(1)->lockForUpdate()->first() ?? new SocialEventAccountMapping;
            $accounts = Account::whereIn('id', array_values($data))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach (self::ACCOUNT_GROUPS as $field => $group) {
                $account = $accounts->get($data[$field]);
                if (! $account || ! $account->is_active || $account->group !== $group) {
                    throw ValidationException::withMessages([$field => 'Pilih akun aktif dari kelompok yang sesuai. Penerimaan Midtrans wajib menggunakan Dana dalam Penyelesaian Midtrans.']);
                }
            }
            $mapping->forceFill(['id' => 1, ...$data, 'updated_by' => $request->user()->id])->save();
        }, 3);

        return back()->with('status', 'Pemetaan disimpan. Transaksi lama tidak diproses otomatis; jurnal yang sudah ada tetap dipertahankan.');
    }

    public function retry(Request $request, PaymentAttempt $payment, RevenuePosting $posting): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']]);
        if (! $payment->paid_at || $payment->advance_status === 'legacy' || $payment->environment === 'unknown') {
            throw ValidationException::withMessages(['accounting' => 'Pembayaran belum terverifikasi atau merupakan transaksi lama yang tidak diproses melalui backfill otomatis.']);
        }
        $posting->process($payment, $request->user()->id);

        return back()->with('status', 'Pemrosesan jurnal selesai. Periksa status uang muka dan pendapatan; pembayaran dan tiket tetap dipertahankan.');
    }
}
