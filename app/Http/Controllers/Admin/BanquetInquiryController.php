<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BanquetInquiry;
use App\Models\BanquetInquiryAction;
use App\Models\BanquetPackage;
use App\Support\AdminNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BanquetInquiryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(BanquetInquiry::transitions()))],
            'package' => ['nullable', 'string', 'max:50'],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $query = BanquetInquiry::query()->orderByDesc('created_at')->orderByDesc('id');

        if (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }
        if (filled($filters['package'] ?? null)) {
            $query->where('package_type', $filters['package']);
        }
        if (filled($filters['q'] ?? null)) {
            $query->where(fn ($q) => $q->where('code', 'like', '%'.$filters['q'].'%')
                ->orWhere('contact_name', 'like', '%'.$filters['q'].'%'));
        }
        if (filled($filters['from'] ?? null)) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if (filled($filters['to'] ?? null)) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        $inquiries = $query->paginate(15)->withQueryString();

        return view('admin.packages.inquiries', [
            'groups' => AdminNavigation::groups(),
            'module' => 'inquiry-paket',
            'inquiries' => $inquiries,
            'filters' => $filters,
            'packages' => Schema::hasTable('banquet_packages') ? BanquetPackage::orderBy('name')->get() : collect(),
        ]);
    }

    public function show(Request $request, BanquetInquiry $inquiry): View
    {
        return view('admin.packages.inquiry-show', [
            'groups' => AdminNavigation::groups(), 'module' => 'inquiry-paket',
            'inquiry' => $inquiry->load(['actions.user', 'package']),
            'returnQuery' => $request->only(['status', 'package', 'q', 'from', 'to', 'page']),
        ]);
    }

    public function updateStatus(Request $request, BanquetInquiry $inquiry): RedirectResponse
    {
        abort_unless(Schema::hasTable('banquet_inquiry_actions'), 503, 'Migrasi riwayat Banquet belum diterapkan.');
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(BanquetInquiry::transitions()))],
            'internal_note' => ['nullable', 'string', 'max:2000'],
            'customer_message' => ['nullable', 'string', 'max:2000'],
        ]);
        DB::transaction(function () use ($inquiry, $validated, $request): void {
            $locked = BanquetInquiry::whereKey($inquiry->id)->lockForUpdate()->firstOrFail();
            $next = $validated['status'];
            $internal = trim($validated['internal_note'] ?? '');
            $customer = trim($validated['customer_message'] ?? '');
            if ($next !== $locked->status && ! in_array($next, BanquetInquiry::transitions()[$locked->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'Perpindahan status ini tidak diperbolehkan. Muat ulang detail pengajuan.']);
            }
            if ($next === $locked->status && $internal === '' && $customer === '') {
                throw ValidationException::withMessages(['status' => 'Tulis catatan atau pilih status berikutnya.']);
            }
            $latest = $locked->actions()->latest('id')->first();
            if ($next === $locked->status && $latest?->to_status === $next
                && $latest->internal_note === ($internal ?: null) && $latest->customer_message === ($customer ?: null)) {
                return;
            }
            BanquetInquiryAction::create([
                'banquet_inquiry_id' => $locked->id, 'user_id' => $request->user()->id,
                'from_status' => $locked->status, 'to_status' => $next,
                'internal_note' => $internal ?: null, 'customer_message' => $customer ?: null,
            ]);
            if ($next !== $locked->status) {
                $locked->update(['status' => $next]);
            }
        }, 3);

        return to_route('admin.packages.inquiries.show', ['inquiry' => $inquiry, 'status' => $request->query('status')])
            ->with('status', 'Tindak lanjut pengajuan tersimpan.');
    }
}
