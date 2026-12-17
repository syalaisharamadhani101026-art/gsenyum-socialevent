<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BanquetPackage;
use App\Support\AdminNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BanquetPackageController extends Controller
{
    public function index(): View
    {
        $this->requireTable();

        return view('admin.packages.index', [
            'groups' => AdminNavigation::groups(), 'module' => 'master-paket',
            'packages' => BanquetPackage::withCount('inquiries')->orderBy('id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        $this->requireTable();

        return view('admin.packages.form', ['groups' => AdminNavigation::groups(), 'module' => 'master-paket',
            'package' => new BanquetPackage]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requireTable();
        $data = $this->validated($request);
        $package = BanquetPackage::create($data);

        return to_route('admin.packages.master.show', $package)->with('status', 'Master paket berhasil dibuat.');
    }

    public function show(BanquetPackage $package): View
    {
        $this->requireTable();

        return view('admin.packages.show', ['groups' => AdminNavigation::groups(), 'module' => 'master-paket',
            'package' => $package->loadCount('inquiries')]);
    }

    public function edit(BanquetPackage $package): View
    {
        $this->requireTable();

        return view('admin.packages.form', ['groups' => AdminNavigation::groups(), 'module' => 'master-paket',
            'package' => $package]);
    }

    public function update(Request $request, BanquetPackage $package): RedirectResponse
    {
        $this->requireTable();
        $package->update($this->validated($request, $package));

        return to_route('admin.packages.master.show', $package)->with('status', 'Master paket berhasil diperbarui. Pengajuan lama tetap memakai snapshot.');
    }

    public function status(BanquetPackage $package): RedirectResponse
    {
        $this->requireTable();
        $package->update(['is_active' => ! $package->is_active]);

        return back()->with('status', $package->is_active ? 'Paket diaktifkan.' : 'Paket dinonaktifkan. Riwayat pengajuan tetap tersedia.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?BanquetPackage $package = null): array
    {
        $data = $request->validate([
            'slug' => [$package ? 'sometimes' : 'required', 'string', 'alpha_dash:ascii', 'max:50',
                Rule::unique('banquet_packages', 'slug')->ignore($package?->id)],
            'name' => ['required', 'string', 'max:150'], 'category' => ['required', 'string', 'max:80'],
            'price_per_pax' => ['required', 'integer', 'min:1', 'max:999999999'],
            'min_pax' => ['required', 'integer', 'min:1', 'max:1000'],
            'description' => ['required', 'string', 'max:3000'],
            'image' => ['nullable', Rule::in(['images/events/intimate-wedding.jpg', 'images/events/bistro-cafe.jpg',
                'images/events/diamond-room.jpg', 'images/events/dining.jpg'])],
            'venues_text' => ['required', 'string', 'max:2000'],
            'highlights_text' => ['nullable', 'string', 'max:3000'],
        ]);
        $venues = $this->lines($data['venues_text']);
        if ($venues === []) {
            throw ValidationException::withMessages(['venues_text' => 'Isi setidaknya satu venue.']);
        }
        unset($data['venues_text'], $data['highlights_text']);
        $data['venues'] = $venues;
        $data['highlights'] = $this->lines($request->input('highlights_text', ''));
        if ($package) {
            unset($data['slug']);
        }

        return $data;
    }

    /** @return array<int, string> */
    private function lines(string $text): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $text))->map(fn (string $line): string => trim($line))
            ->filter()->unique()->values()->all();
    }

    private function requireTable(): void
    {
        abort_unless(Schema::hasTable('banquet_packages'), 503, 'Migrasi Master Paket Banquet belum diterapkan.');
    }
}
