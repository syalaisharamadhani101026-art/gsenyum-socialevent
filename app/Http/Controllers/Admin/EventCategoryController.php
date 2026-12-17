<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EventCategoryRequest;
use App\Models\EventCategory;
use App\Support\AdminNavigation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EventCategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', ['groups' => AdminNavigation::groups(), 'module' => 'kategori-acara',
            'categories' => EventCategory::withCount('masters')->orderBy('name')->paginate(20)]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['groups' => AdminNavigation::groups(), 'module' => 'kategori-acara',
            'category' => new EventCategory]);
    }

    public function edit(EventCategory $category): View
    {
        return view('admin.categories.form', ['groups' => AdminNavigation::groups(), 'module' => 'kategori-acara', 'category' => $category]);
    }

    public function store(EventCategoryRequest $request): RedirectResponse
    {
        try {
            EventCategory::create($request->safe()->only('name'));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Nama kategori sudah digunakan. Muat ulang daftar kategori.']);
        }

        return to_route('admin.categories.index')->with('status', 'Kategori acara berhasil ditambahkan.');
    }

    public function update(EventCategoryRequest $request, EventCategory $category): RedirectResponse
    {
        try {
            $category->update($request->safe()->only('name'));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Nama kategori sudah digunakan. Muat ulang daftar kategori.']);
        }

        return to_route('admin.categories.index')->with('status', 'Kategori diperbarui. Salinan kategori pada jadwal lama tetap dipertahankan.');
    }

    public function destroy(Request $request, EventCategory $category): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']]);
        DB::transaction(function () use ($category): void {
            $category = EventCategory::whereKey($category->id)->lockForUpdate()->firstOrFail();
            $count = $category->masters()->count();
            if ($count > 0) {
                throw ValidationException::withMessages(['category' => "Kategori digunakan oleh {$count} master acara. Ubah kategori master tersebut terlebih dahulu."]);
            }
            $category->delete();
        }, 3);

        return to_route('admin.categories.index')->with('status', 'Kategori yang tidak digunakan berhasil dihapus.');
    }
}
