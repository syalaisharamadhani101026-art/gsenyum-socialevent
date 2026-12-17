<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AccountRequest;
use App\Models\Account;
use App\Support\AdminNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(): View
    {
        return view('admin.accounts.index', ['groups' => AdminNavigation::groups(), 'module' => 'daftar-akun',
            'accounts' => Account::withExists(['journalLines', 'expenseEntries', 'fundingEntries', 'receiptMappings', 'advanceMappings', 'revenueMappings'])->orderBy('code')->paginate(20)]);
    }

    public function create(): View
    {
        return view('admin.accounts.form', ['groups' => AdminNavigation::groups(), 'module' => 'daftar-akun', 'account' => new Account, 'used' => false]);
    }

    public function store(AccountRequest $request): RedirectResponse
    {
        Account::create($request->validated());

        return to_route('admin.accounts.index')->with('status', 'Akun berhasil ditambahkan.');
    }

    public function edit(Account $account): View
    {
        return view('admin.accounts.form', ['groups' => AdminNavigation::groups(), 'module' => 'daftar-akun', 'account' => $account, 'used' => $account->isUsed()]);
    }

    public function update(AccountRequest $request, Account $account): RedirectResponse
    {
        DB::transaction(function () use ($request, $account): void {
            $account = Account::whereKey($account->id)->lockForUpdate()->firstOrFail();
            $data = $request->validated();
            if ($account->isUsed() && ($account->code !== $data['code'] || $account->group !== $data['group'])) {
                throw ValidationException::withMessages(['code' => 'Kode dan kelompok akun yang sudah dipakai tidak dapat diubah. Nama dan status aktif tetap dapat diperbarui.']);
            }
            $account->update($data);
        }, 3);

        return to_route('admin.accounts.index')->with('status', 'Akun berhasil diperbarui. Jurnal lama tetap dipertahankan.');
    }

    public function destroy(Request $request, Account $account): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']]);
        DB::transaction(function () use ($account): void {
            $account = Account::whereKey($account->id)->lockForUpdate()->firstOrFail();
            if ($reason = $account->deletionReason()) {
                throw ValidationException::withMessages(['account' => $reason.' Gunakan Edit untuk menonaktifkan akun.']);
            }
            $account->delete();
        }, 3);

        return to_route('admin.accounts.index')->with('status', 'Akun yang tidak digunakan berhasil dihapus.');
    }
}
