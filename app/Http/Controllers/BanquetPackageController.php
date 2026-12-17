<?php

namespace App\Http\Controllers;

use App\Models\BanquetInquiry;
use App\Models\BanquetPackage;
use App\Support\BanquetCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BanquetPackageController extends Controller
{
    public function index(Request $request): View
    {
        if (! $request->session()->has('banquet_form_token')) {
            $request->session()->put('banquet_form_token', (string) Str::uuid());
        }

        return view('customer.packages.index', [
            'packages' => BanquetCatalog::packages(),
            'submittedInquiry' => session('submittedInquiry'),
            'formToken' => $request->session()->get('banquet_form_token'),
        ]);
    }

    public function inquiry(Request $request): RedirectResponse
    {
        $packages = BanquetCatalog::packages();
        $validated = $request->validate([
            'form_token' => ['required', 'uuid'],
            'package_type' => ['required', 'string', Rule::in(array_column($packages, 'id'))],
            'venue_name' => ['required', 'string', 'max:100'],
            'event_date' => ['required', 'date', 'after_or_equal:'.now('Asia/Jakarta')->format('Y-m-d')],
            'pax' => ['required', 'integer', 'min:1', 'max:1000'],
            'contact_name' => ['required', 'string', 'max:150'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_whatsapp' => ['required', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! hash_equals((string) $request->session()->get('banquet_form_token', ''), $validated['form_token'])) {
            return back()->withErrors(['form_token' => 'Formulir sudah diproses. Muat ulang halaman sebelum mengirim pengajuan lain.'])->withInput();
        }
        $package = BanquetCatalog::findAvailable($validated['package_type']);
        if (! $package || ! in_array($validated['venue_name'], $package['venues'], true)) {
            return back()->withErrors(['venue_name' => 'Pilih venue yang tersedia untuk paket ini.'])->withInput();
        }
        if ((int) $validated['pax'] < $package['min_pax']) {
            return back()->withErrors(['pax' => 'Jumlah peserta minimal '.$package['min_pax'].' pax untuk paket ini.'])->withInput();
        }
        $cost = (int) $validated['pax'] * $package['price_per_pax'];
        $code = 'INQ-'.now('Asia/Jakarta')->format('ym').'-'.strtoupper(bin2hex(random_bytes(4)));

        $attributes = [
            'code' => $code,
            'package_type' => $validated['package_type'],
            'package_name' => $package['name'],
            'venue_name' => $validated['venue_name'],
            'event_date' => $validated['event_date'],
            'pax' => (int) $validated['pax'],
            'estimated_cost' => $cost,
            'contact_name' => $validated['contact_name'],
            'contact_email' => $validated['contact_email'],
            'contact_whatsapp' => $validated['contact_whatsapp'],
            'notes' => $validated['notes'] ?? null,
            'status' => BanquetInquiry::STATUS_NEW,
        ] + (Schema::hasColumn('banquet_inquiries', 'banquet_package_id') ? [
            'banquet_package_id' => BanquetPackage::where('slug', $package['id'])->value('id'),
            'package_rate' => $package['price_per_pax'], 'package_min_pax' => $package['min_pax'],
            'package_highlights' => $package['highlights'], 'form_token' => $validated['form_token'],
        ] : []);
        $inquiry = array_key_exists('form_token', $attributes)
            ? BanquetInquiry::firstOrCreate(['form_token' => $validated['form_token']], $attributes)
            : BanquetInquiry::create($attributes);
        $request->session()->put('banquet_form_token', (string) Str::uuid());

        return back()->with('submittedInquiry', [
            'code' => $inquiry->code,
            'package_name' => $inquiry->package_name,
            'venue_name' => $inquiry->venue_name,
            'event_date' => $inquiry->event_date->locale('id')->translatedFormat('l, j F Y'),
            'pax' => $inquiry->pax,
            'estimated_cost' => number_format($inquiry->estimated_cost, 0, ',', '.'),
            'contact_name' => $inquiry->contact_name,
            'contact_whatsapp' => $inquiry->contact_whatsapp,
        ])->with('success', 'Pengajuan diterima. Harga bersifat indikatif; tanggal dan venue belum dipesan. Tim Banquet akan meninjau permintaan Anda.');
    }
}
