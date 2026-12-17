<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EventMasterRequest;
use App\Models\EventCategory;
use App\Models\EventMaster;
use App\Models\EventSchedule;
use App\Support\AdminNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class EventMasterController extends Controller
{
    public function index(): View
    {
        return view('admin.masters.index', [
            'groups' => AdminNavigation::groups(), 'module' => 'master-acara',
            'masters' => EventMaster::with('eventCategory')->withCount('schedules')->withSum('costs', 'amount')->orderByDesc('id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.masters.form', [
            'groups' => AdminNavigation::groups(), 'module' => 'master-acara', 'master' => new EventMaster,
            'categories' => EventCategory::orderBy('name')->get(),
        ]);
    }

    public function store(EventMasterRequest $request): RedirectResponse
    {
        $this->persist($request);

        return to_route('admin.masters.index')->with('status', 'Master acara berhasil ditambahkan.');
    }

    public function edit(EventMaster $master): View
    {
        return view('admin.masters.form', [
            'groups' => AdminNavigation::groups(), 'module' => 'master-acara', 'master' => $master->load('costs'),
            'categories' => EventCategory::orderBy('name')->get(),
        ]);
    }

    public function update(EventMasterRequest $request, EventMaster $master): RedirectResponse
    {
        $this->persist($request, $master);

        return to_route('admin.masters.index')->with('status', 'Master acara diperbarui. Jadwal yang sudah tersimpan tetap memakai salinannya sendiri.');
    }

    public function destroy(Request $request, EventMaster $master): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']]);
        DB::transaction(function () use ($master): void {
            $master = EventMaster::whereKey($master->id)->lockForUpdate()->firstOrFail();
            $count = $master->schedules()->count();
            if ($count > 0) {
                throw ValidationException::withMessages(['master' => "Master digunakan oleh {$count} jadwal. Jadwal dan transaksi terkait dipertahankan; master tidak dapat dihapus."]);
            }
            $master->delete();
        }, 3);

        return to_route('admin.masters.index')->with('status', 'Master yang belum digunakan berhasil dihapus. Foto tersimpan tetap dipertahankan.');
    }

    private function persist(EventMasterRequest $request, ?EventMaster $original = null): void
    {
        $upload = null;
        try {
            DB::transaction(function () use ($request, $original, &$upload): void {
                $category = EventCategory::whereKey($request->integer('event_category_id'))->lockForUpdate()->firstOrFail();
                $master = $original ? EventMaster::whereKey($original->id)->lockForUpdate()->firstOrFail() : new EventMaster;
                $data = [...$request->safe()->only(['title', 'description']),
                    'event_category_id' => $category->id, 'category' => $category->name,
                    'image' => $master->image ?? 'images/events/gala.jpg'];
                if ($photo = $request->file('photo')) {
                    $upload = $photo->hashName('event-masters');
                    try {
                        $stored = $photo->store('event-masters', 'public');
                    } catch (Throwable) {
                        $stored = false;
                    }
                    if (! $stored) {
                        throw ValidationException::withMessages(['photo' => 'Foto gagal disimpan. Data master belum diubah; coba kembali.']);
                    }
                    $data['image'] = 'storage/'.$stored;
                }
                $master->fill($data)->save();
                $master->costs()->delete();
                $master->costs()->createMany($request->validated('costs', []));
            });
        } catch (Throwable $exception) {
            if ($upload) {
                try {
                    if (! EventMaster::where('image', 'storage/'.$upload)->exists()
                        && ! EventSchedule::where('image', 'storage/'.$upload)->exists()) {
                        Storage::disk('public')->delete($upload);
                    }
                } catch (Throwable) {
                    // Keep the file if storage/database state cannot be verified safely.
                }
            }
            throw $exception;
        }
    }
}
